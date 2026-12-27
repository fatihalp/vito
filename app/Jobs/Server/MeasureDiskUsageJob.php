<?php

namespace App\Jobs\Server;

use App\Actions\Monitoring\GetDiskUsage;
use App\Models\Server;
use App\Traits\UniqueQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class MeasureDiskUsageJob implements ShouldQueue
{
    use Queueable;
    use UniqueQueue;

    public int $timeout = 780;

    public function __construct(private Server $server, private string $path)
    {
        $this->onConnection('ssh')->onQueue('site-sizes');
    }

    public function handle(GetDiskUsage $usage): void
    {
        $this->run("disk-usage-{$this->server->id}", function () use ($usage): void {
            $usage->measure($this->server, $this->path);
        });
    }

    protected function whenLocked(): void
    {
        $this->release(10);
    }

    public function failed(Throwable $e): void
    {
        app(GetDiskUsage::class)->markFailed($this->server, $this->path);
    }
}
