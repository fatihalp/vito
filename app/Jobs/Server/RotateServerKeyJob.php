<?php

namespace App\Jobs\Server;

use App\Actions\Server\RotateServerKey;
use App\Models\Server;
use App\Models\ServerLog;
use App\Traits\UniqueQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RotateServerKeyJob implements ShouldQueue
{
    use Queueable;
    use UniqueQueue;

    public function __construct(protected Server $server) {}

    public function handle(): void
    {
        $this->run("server-{$this->server->id}", fn () => app(RotateServerKey::class)->run($this->server));
    }

    public function failed(Throwable $e): void
    {
        app(RotateServerKey::class)->finish($this->server, $e->getMessage());
        ServerLog::log($this->server, 'rotate-server-key-failed', $e->getMessage());
    }
}
