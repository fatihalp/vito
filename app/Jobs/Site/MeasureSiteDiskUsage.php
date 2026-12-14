<?php

namespace App\Jobs\Site;

use App\Actions\Site\GetSiteDiskUsage;
use App\Traits\UniqueQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class MeasureSiteDiskUsage implements ShouldQueue, ShouldBeUnique
{
    use Queueable;
    use UniqueQueue;

    public int $timeout = 90;

    public int $uniqueFor = 3900;

    public function __construct(private int $siteId, private int $serverId, private string $key)
    {
        $this->onConnection('ssh')->onQueue('site-sizes');
    }

    public function uniqueId(): string
    {
        return $this->key;
    }

    public function handle(GetSiteDiskUsage $usage): void
    {
        $this->run("server-{$this->serverId}", function () use ($usage): void {
            $usage->measure($this->siteId, $this->serverId, $this->key);
        });
    }

    protected function whenLocked(): void
    {
        $this->release(random_int(3, 10));
    }

    public function failed(Throwable $e): void
    {
        Cache::put($this->key, 'failed', 300);
    }
}
