<?php

namespace App\Services\ProcessManager;

use App\DTOs\ServiceLog;
use App\Enums\WorkerStatus;
use App\Models\Worker;
use App\Services\HasLogs;
use Illuminate\Validation\ValidationException;

class Supervisor extends AbstractProcessManager implements HasLogs
{
    public static function id(): string
    {
        return 'supervisor';
    }

    public static function type(): string
    {
        return 'process_manager';
    }

    public function unit(): string
    {
        return 'supervisor';
    }

    public function install(): void
    {
        $this->service->server->ssh()
            ->setLog($this->service->log)
            ->exec(
                view('ssh.services.process-manager.supervisor.install-supervisor'),
                'install-supervisor'
            );
        event('service.installed', $this->service);
        $this->service->server->os()->cleanup();
    }

    public function uninstall(): void
    {
        $this->service->server->ssh()->exec(
            view('ssh.services.process-manager.supervisor.uninstall-supervisor'),
            'uninstall-supervisor'
        );
        event('service.uninstalled', $this->service);
        $this->service->server->os()->cleanup();
    }

    public static function formatEnvironment(array $environment): string
    {
        return collect($environment)
            ->filter(fn (string $value, string $key): bool => preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $key) === 1)
            ->map(function (string $value, string $key): string {
                $sanitized = str_replace(["\r", "\n", '"'], '', $value);

                return $key.'="'.str_replace('%', '%%', $sanitized).'"';
            })
            ->implode(',');
    }

    public function writeConfig(Worker $worker): void
    {
        $this->service->server->ssh()->write(
            "/etc/supervisor/conf.d/{$worker->id}.conf",
            view('ssh.services.process-manager.supervisor.worker', [
                'name' => (string) $worker->id,
                'directory' => $worker->workingDirectory(),
                'command' => str_replace('%', '%%', $worker->command),
                'user' => $worker->user,
                'autoStart' => var_export($worker->auto_start, true),
                'autoRestart' => var_export($worker->auto_restart, true),
                'numprocs' => (string) $worker->numprocs,
                'logFile' => $worker->getLogFile(),
                'environment' => self::formatEnvironment($worker->effectiveEnvironment()),
            ]),
            'root'
        );
    }

    public function create(Worker $worker): void
    {
        $this->writeConfig($worker);

        $this->service->server->ssh()->exec(
            view('ssh.services.process-manager.supervisor.create-worker', [
                'id' => $worker->id,
                'logFile' => $worker->getLogFile(),
                'user' => $worker->user,
                'initiatedBy' => $worker->creator?->name ?? user()?->name,
            ]),
            'create-worker',
            $worker->site_id
        );
    }

    public function delete(int $id, ?int $siteId = null): void
    {
        $this->service->server->ssh()->exec(
            view('ssh.services.process-manager.supervisor.delete-worker', [
                'id' => $id,
                'logFile' => Worker::query()->find($id)?->getLogFile() ?? "/home/{$this->service->server->getSshUser()}/.logs/workers/{$id}.log",
            ]),
            'delete-worker',
            $siteId
        );
    }

    public function restart(int $id, ?int $siteId = null, ?string $initiatedBy = null): void
    {
        $this->runWorkerAction('restart', $id, $siteId, $initiatedBy);
    }

    public function stop(int $id, ?int $siteId = null, ?string $initiatedBy = null): void
    {
        $this->runWorkerAction('stop', $id, $siteId, $initiatedBy);
    }

    public function start(int $id, ?int $siteId = null, ?string $initiatedBy = null): void
    {
        $this->runWorkerAction('start', $id, $siteId, $initiatedBy);
    }

    private function runWorkerAction(string $action, int $id, ?int $siteId, ?string $initiatedBy): void
    {
        $worker = $this->service->server->workers()->find($id) ?? Worker::find($id);

        $this->service->server->ssh()->exec(
            view("ssh.services.process-manager.supervisor.{$action}-worker", [
                'id' => $id,
                'logFile' => $worker?->getLogFile(),
                'user' => $worker?->user,
                'initiatedBy' => $initiatedBy,
            ]),
            "{$action}-worker",
            $siteId
        );
    }

    public function restartMany(array $ids, ?int $siteId = null): string
    {

        if ($ids === []) {
            return '';
        }

        return $this->service->server->ssh()->exec(
            view('ssh.services.process-manager.supervisor.restart-workers', [
                'ids' => $ids,
            ]),
            'restart-workers',
            $siteId
        );
    }

    public function restartAll(?int $siteId = null): void
    {
        $ids = $this->service->server->workers()
            ->when($siteId !== null, fn ($query) => $query->where('site_id', $siteId))
            ->whereNotIn('status', [WorkerStatus::CREATING, WorkerStatus::DELETING])
            ->pluck('id')
            ->all();

        $this->restartMany($ids, $siteId);
    }

    public function statuses(): array
    {
        $output = $this->service->server->ssh()->exec(
            view('ssh.services.process-manager.supervisor.worker-statuses'),
            'worker-statuses'
        );

        $statuses = [];

        foreach (explode("\n", $output) as $line) {
            $parts = preg_split('/\s+/', trim($line), 3) ?: [];

            if (count($parts) < 2) {
                continue;
            }

            $group = explode(':', $parts[0], 2)[0];

            if (! ctype_digit($group)) {
                continue;
            }

            $statuses[(int) $group][$parts[0]] = [
                'state' => strtoupper($parts[1]),
                'description' => $parts[2] ?? '',
            ];
        }

        return $statuses;
    }

    public function getLogs(string $user, string $logPath, int $lines = 100): string
    {
        $lines = max(1, min($lines, 10000));

        return $this->service->server->ssh($user)->exec(
            'tail -n '.$lines.' '.escapeshellarg($logPath)
        );
    }

    public function clearLogs(Worker $worker): void
    {
        $id = (int) $worker->id;
        $process = "{$id}:{$id}_00";
        $processes = $this->statuses()[$id] ?? [];

        if (! isset($processes[$process])) {
            throw ValidationException::withMessages(['worker' => 'The worker was not found in Supervisor.']);
        }

        $this->service->server->ssh()->exec(
            view('ssh.services.process-manager.supervisor.clear-worker-logs', [
                'process' => $process,
                'reopen' => (int) $worker->numprocs === 1 && count($processes) === 1 && $processes[$process]['state'] === 'RUNNING',
                'logFile' => $worker->getLogFile(),
            ])
        );
    }

    public function versionCommand(): ?string
    {
        return 'supervisord --version';
    }

    public function logs(): array
    {
        return [
            new ServiceLog(
                key: 'supervisor:general',
                serviceLabel: 'Supervisor',
                label: 'General log',
                source: ServiceLog::SOURCE_FILE,
                target: '/var/log/supervisor/supervisord.log',
            ),
        ];
    }
}
