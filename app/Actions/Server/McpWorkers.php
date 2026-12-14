<?php

namespace App\Actions\Server;

use App\Actions\Worker\CreateWorker;
use App\Actions\Worker\EditWorker;
use App\Actions\Worker\GetWorkerLogs;
use App\Actions\Worker\ManageWorker;
use App\Enums\WorkerStatus;
use App\Http\Resources\WorkerResource;
use App\Models\Server;
use App\Models\Site;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class McpWorkers
{
    private const array EDITABLE_FIELDS = ['name', 'command', 'directory', 'auto_start', 'auto_restart', 'numprocs'];

    public const array TRANSITIONS = ['start', 'stop', 'restart'];

    public const int MAX_PROCESSES = 20;

    public function __construct(
        private CreateWorker $creator,
        private EditWorker $editor,
        private ManageWorker $manager,
        private GetWorkerLogs $logReader,
    ) {}

    public function list(Server $server, User $user, int $page, ?int $workerId): array
    {
        Gate::forUser($user)->authorize('viewAny', [Worker::class, $server]);

        $workers = $this->query($server)
            ->with(['site', 'creator'])
            ->when($workerId !== null, fn ($query) => $query->whereKey($workerId))
            ->orderBy('id')
            ->simplePaginate(25, page: $page);

        return [
            'workers' => $workers->getCollection()->map(
                fn (Worker $worker): array => Arr::except((new WorkerResource($worker))->resolve(), ['creator']),
            )->all(),
            'next_page' => $workers->hasMorePages() ? $workers->currentPage() + 1 : null,
        ];
    }

    public function logs(Server $server, User $user, int $workerId, int $lines): array
    {
        $worker = $this->query($server)->whereKey($workerId)->firstOrFail();
        Gate::forUser($user)->authorize('view', [$worker, $server]);

        return [
            'worker_id' => $worker->id,
            'logs' => mb_scrub($this->logReader->getLogs($worker, $lines), 'UTF-8'),
        ];
    }

    public function update(Server $server, User $user, int $workerId, array $changes): array
    {
        $changes = Validator::make(['changes' => $changes], [
            'changes' => ['required', 'array:'.implode(',', self::EDITABLE_FIELDS)],
            'changes.numprocs' => ['sometimes', 'integer', 'between:1,'.self::MAX_PROCESSES],
        ])->validate()['changes'];

        return DB::transaction(function () use ($server, $user, $workerId, $changes): array {
            $worker = $this->query($server)->whereKey($workerId)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('update', [$worker, $server]);

            $this->ensureIdle($worker);

            if (Arr::hasAny($changes, ['command', 'directory']) && ! $this->runsAsDedicatedUser($worker)) {
                throw ValidationException::withMessages(['worker_id' => 'The command and directory can only be changed for workers that run as the dedicated user of their site.']);
            }

            return $this->summary($this->editor->edit($worker, array_replace($worker->only([...self::EDITABLE_FIELDS, 'user']), $changes)));
        });
    }

    public function create(Site $site, User $user, array $input): array
    {
        Gate::forUser($user)->authorize('create', [Worker::class, $site->server, $site]);

        return $this->summary($this->creator->create($site->server, [
            'name' => $input['name'],
            'command' => $input['command'],
            'user' => $site->user,
            'auto_start' => true,
            'auto_restart' => true,
            'numprocs' => $input['numprocs'] ?? 1,
        ], $site, $user));
    }

    public function transition(Site $site, User $user, int $workerId, string $action): array
    {
        $worker = $site->workers()->where('server_id', $site->server_id)->whereKey($workerId)->firstOrFail();
        Gate::forUser($user)->authorize('update', [$worker, $site->server, $site]);
        $this->ensureIdle($worker);

        match ($action) {
            'start' => $this->manager->start($worker, $user),
            'stop' => $this->manager->stop($worker, $user),
            'restart' => $this->manager->restart($worker, $user),
        };

        return $this->summary($worker);
    }

    public function summary(Worker $worker): array
    {
        return [
            'worker_id' => $worker->id,
            'status' => $worker->status->getText(),
            'status_color' => $worker->status->getColor(),
        ];
    }

    private function ensureIdle(Worker $worker): void
    {
        if (! in_array($worker->status, [WorkerStatus::RUNNING, WorkerStatus::STOPPED, WorkerStatus::FAILED], true)) {
            throw ValidationException::withMessages(['worker_id' => 'The worker has an operation in progress.']);
        }
    }

    private function runsAsDedicatedUser(Worker $worker): bool
    {
        return $worker->site !== null && $worker->site->hasDedicatedUser() && $worker->user === $worker->site->user;
    }

    private function query(Server $server): HasMany
    {
        return $server->workers()->where(fn ($workers) => $workers->whereNull('site_id')
            ->orWhereHas('site.server', fn ($servers) => $servers->where('project_id', $server->project_id)));
    }
}
