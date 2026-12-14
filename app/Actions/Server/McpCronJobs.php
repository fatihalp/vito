<?php

namespace App\Actions\Server;

use App\Actions\CronJob\CreateCronJob;
use App\Actions\CronJob\DeleteCronJob;
use App\Http\Resources\CronJobResource;
use App\Models\CronJob;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class McpCronJobs
{
    public function __construct(private CreateCronJob $creator, private DeleteCronJob $remover) {}

    public function list(Site $site, User $user, int $page): array
    {
        Gate::forUser($user)->authorize('viewAny', [CronJob::class, $site->server, $site]);
        $cronJobs = $site->cronJobs()->orderBy('id')->simplePaginate(25, page: $page);

        return [
            'cron_jobs' => $cronJobs->getCollection()->map($this->summary(...))->all(),
            'next_page' => $cronJobs->hasMorePages() ? $cronJobs->currentPage() + 1 : null,
        ];
    }

    public function create(Site $site, User $user, array $input): array
    {
        Gate::forUser($user)->authorize('create', [CronJob::class, $site->server, $site]);

        return $this->summary($this->creator->create($site->server, [
            'name' => $input['name'] ?? null,
            'command' => $input['command'],
            'frequency' => $input['frequency'],
            'user' => $site->user,
        ], $site));
    }

    public function delete(Site $site, User $user, int $cronJobId): array
    {
        $cronJob = $site->cronJobs()->where('user', $site->user)->whereKey($cronJobId)->firstOrFail();
        Gate::forUser($user)->authorize('delete', [$cronJob, $site->server, $site]);
        $this->remover->delete($site->server, $cronJob);

        return ['cron_job_id' => $cronJobId, 'deleted' => true];
    }

    private function summary(CronJob $cronJob): array
    {
        return (new CronJobResource($cronJob))->resolve();
    }
}
