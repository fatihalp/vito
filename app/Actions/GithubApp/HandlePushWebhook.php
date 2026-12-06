<?php

namespace App\Actions\GithubApp;

use App\Jobs\Site\TriggerDeployFromWebhookJob;
use App\Models\Site;
use App\Models\SourceControl;

class HandlePushWebhook
{
    
    public function handle(array $payload): void
    {
        $installationId = (int) ($payload['installation']['id'] ?? 0);
        $repository = (string) ($payload['repository']['full_name'] ?? '');
        $ref = (string) ($payload['ref'] ?? '');
        $head = (string) ($payload['after'] ?? '');

        if ($installationId <= 0 || $repository === '' || ! str_starts_with($ref, 'refs/heads/')
            || ! empty($payload['deleted']) || preg_match('/^(?!0{40}$)[0-9a-f]{40}$/D', $head) !== 1) {
            return;
        }
        $branch = substr($ref, strlen('refs/heads/'));
        if ($branch === '') {
            return;
        }

        $sourceControl = SourceControl::query()
            ->where('provider', SourceControl::PROVIDER_GITHUB_APP)
            ->where('external_identifier', (string) $installationId)
            ->first();

        if (! $sourceControl instanceof SourceControl) {
            return;
        }

        $sites = Site::query()
            ->with('gitHook')
            ->where('source_control_id', $sourceControl->id)
            ->whereRaw('LOWER(repository) = ?', [strtolower($repository)])
            ->where('branch', $branch)
            ->get();

        foreach ($sites as $site) {
            $gitHook = $site->gitHook;
            if (! $gitHook || $site->branch !== $branch) {
                continue;
            }
            if (! in_array('deploy', (array) $gitHook->actions, true)) {
                continue;
            }

            TriggerDeployFromWebhookJob::dispatch($site->id, $sourceControl->id, $site->repository, $branch);
        }
    }
}
