<?php

namespace App\Actions\Server;

use App\Actions\Site\CancelDeployment;
use App\Actions\Site\Deploy;
use App\Actions\Site\UpdateDeploymentScript;
use App\Enums\DeploymentStatus;
use App\Enums\DeploymentTrigger;
use App\Models\Deployment;
use App\Models\DeploymentScript;
use App\Models\ServerLog;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class McpDeployments
{
    public function __construct(
        private Deploy $deployer,
        private CancelDeployment $canceller,
        private UpdateDeploymentScript $scriptUpdater,
    ) {}

    public function list(Site $site, int $page): array
    {
        $deployments = $site->deployments()->latest('id')->simplePaginate(25, page: $page);

        return [
            'deployments' => $deployments->getCollection()->map($this->summary(...))->all(),
            'next_page' => $deployments->hasMorePages() ? $deployments->currentPage() + 1 : null,
        ];
    }

    public function start(Site $site, User $user): array
    {
        if (! $site->isReady() || $site->isSuspended() || $site->isSelf()) {
            throw ValidationException::withMessages(['site_id' => 'This site is unavailable for deployment through MCP.']);
        }

        $deployment = Cache::lock("mcp:deploy:{$site->id}", 300)->get(function () use ($site, $user): Deployment {
            if ($site->deployments()->where('status', DeploymentStatus::DEPLOYING)->exists()) {
                throw ValidationException::withMessages(['site_id' => 'A deployment is already running for this site.']);
            }

            return $this->deployer->run($site, user: $user, trigger: DeploymentTrigger::MCP);
        });

        if (! $deployment) {
            throw ValidationException::withMessages(['site_id' => 'A deployment is already starting for this site.']);
        }

        return $this->summary($deployment);
    }

    public function cancel(Site $site, User $user, int $deploymentId): array
    {
        if ($site->isSelf()) {
            throw ValidationException::withMessages(['site_id' => 'This site is unavailable for deployment through MCP.']);
        }

        return $this->summary($this->canceller->cancel($site, $site->deployments()->whereKey($deploymentId)->firstOrFail(), $user));
    }

    public function scripts(Site $site): array
    {
        $site->ensureDeploymentScriptsExist();

        return [
            'site_id' => $site->id,
            'scripts' => $site->deploymentScripts()->orderBy('id')->get()->map($this->scriptSummary(...))->all(),
        ];
    }

    public function updateScript(Site $site, array $input): array
    {
        $site->ensureDeploymentScriptsExist();
        $script = $site->deploymentScripts()->where('name', $input['name'])->firstOrFail();
        $this->scriptUpdater->update($script, [
            'script' => $input['script'],
            'restart_workers' => $input['restart_workers'] ?? $script->shouldRestartWorkers(),
        ]);

        return $this->scriptSummary($script);
    }

    public function logs(Site $site, int $deploymentId, int $lines): array
    {
        $deployment = $site->deployments()->whereKey($deploymentId)->firstOrFail();
        $log = $deployment->log()
            ->where('server_id', $site->server_id)
            ->where('site_id', $site->id)
            ->first();

        if ($log && ServerLog::query()->where('disk', $log->disk)->where('name', $log->name)->whereKeyNot($log->id)->exists()) {
            throw ValidationException::withMessages(['deployment_id' => 'The log file is shared with another operation.']);
        }

        $content = $log?->getContent($lines);

        return [
            'deployment' => $this->summary($deployment),
            'logs' => $content === null ? null : mb_scrub($content, 'UTF-8'),
        ];
    }

    private function scriptSummary(DeploymentScript $script): array
    {
        return [
            'name' => $script->name,
            'script' => $script->content,
            'restart_workers' => $script->shouldRestartWorkers(),
        ];
    }

    private function summary(Deployment $deployment): array
    {
        return [
            'id' => $deployment->id,
            'site_id' => $deployment->site_id,
            'status' => $deployment->status->getText(),
            'status_color' => $deployment->status->getColor(),
            'trigger' => $deployment->trigger?->getText(),
            'commit_id' => $deployment->commit_id,
            'created_at' => $deployment->created_at,
            'finished_at' => $deployment->finished_at,
        ];
    }
}
