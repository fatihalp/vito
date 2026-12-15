<?php

namespace App\Actions\Site;

use App\Models\Site;

class SyncSiteDeployKey
{
    public function setup(Site $site): void
    {
        if (! $site->sourceControl) {
            return;
        }

        if ($site->sourceControl->isGithubApp()) {
            return;
        }

        $os = $site->server->os();

        if (! $site->getRawOriginal('ssh_key') && empty($site->type_data['deploy_key_id'])) {
            $keyName = 'site_'.$site->id;
            $os->generateSSHKey($keyName, $site);
            $site->ssh_key = $os->readSSHKey($keyName, $site);
            $site->save();
        }

        if (empty($site->type_data['deploy_key_id'])) {
            $keyId = $site->sourceControl?->provider()?->deployKey(
                $site->getDeployKeyName(),
                $site->repository,
                $site->ssh_key
            );
            $site->jsonUpdate('type_data', 'deploy_key_id', $keyId);
        }
    }
}
