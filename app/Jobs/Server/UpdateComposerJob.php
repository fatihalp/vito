<?php

namespace App\Jobs\Server;

use App\Actions\Server\UpdateComposer;
use App\Enums\ServerStatus;
use App\Exceptions\SSHCommandError;
use App\Models\Server;
use App\Models\ServerLog;
use App\Traits\UniqueQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class UpdateComposerJob implements ShouldQueue
{
    use Queueable;
    use UniqueQueue;

    public function __construct(
        protected ServerLog $log,
        protected int $projectId,
        protected string $lockOwner,
    ) {}

    public function handle(): void
    {
        $this->run("server-{$this->log->server_id}", function (): void {
            $lock = Cache::restoreLock(UpdateComposer::lockKey($this->log->server_id), $this->lockOwner);
            if (! $lock->isOwnedByCurrentProcess()) {
                throw new RuntimeException('The Composer update reservation has expired.');
            }

            $server = Server::query()->whereKey($this->log->server_id)->where('project_id', $this->projectId)->first();

            if ($server?->status !== ServerStatus::READY) {
                throw new RuntimeException('The server is no longer ready in the original project.');
            }

            $ssh = $server->ssh();
            if ($server->project_id !== $this->projectId || $server->status !== ServerStatus::READY) {
                throw new RuntimeException('The server is no longer ready in the original project.');
            }

            $ssh->setLog($this->log)->exec(view('ssh.composer.update'), timeout: 600);

            $this->log->write("\nComposer update completed.\n");
            $lock->release();
        });
    }

    public function failed(Throwable $e): void
    {
        Cache::restoreLock(UpdateComposer::lockKey($this->log->server_id), $this->lockOwner)->release();

        $detail = $e instanceof SSHCommandError ? '' : ' '.$e->getMessage();
        $this->log->write("\n[ERROR] Composer update failed.{$detail}\n");
    }
}
