<?php

namespace App\Policies;

use App\Enums\SiteResourceType;
use App\Models\Server;
use App\Models\Site;
use App\Models\SiteResource;
use App\Models\User;
use App\SiteTypes\VitoSite;
use App\Traits\HasRolePolicies;

class SiteResourcePolicy
{
    use HasRolePolicies;

    public function viewAny(User $user, Site $site, Server $server): bool
    {
        return $site->server_id === $server->id && $this->hasReadAccess($user, $server->project);
    }

    public function create(User $user, Site $site, Server $server, ?SiteResourceType $type): bool
    {
        return $site->server_id === $server->id
            && $this->hasServerWriteAccess($user, $server)
            && $server->isReady()
            && ($site->isReady() || (
                in_array($type, [SiteResourceType::DATABASE, SiteResourceType::CACHE], true)
                && $site->type === VitoSite::id()
                && $site->isInstallationFailed()
                && $site->progress_step === 'running-auto-install'
                && filled($site->path)
                && filled($site->user)
            ));
    }

    public function view(User $user, SiteResource $resource, Site $site, Server $server): bool
    {
        return $resource->site_id === $site->id &&
            $site->server_id === $server->id &&
            $this->hasReadAccess($user, $server->project);
    }

    public function update(User $user, SiteResource $resource, Site $site, Server $server): bool
    {
        return $resource->site_id === $site->id &&
            $site->server_id === $server->id &&
            $this->hasServerWriteAccess($user, $server) && $server->isReady() && $site->isReady();
    }

    public function delete(User $user, SiteResource $resource, Site $site, Server $server): bool
    {
        return $resource->site_id === $site->id &&
            $site->server_id === $server->id &&
            $this->hasServerWriteAccess($user, $server) && $server->isReady();
    }

    public function revealCredentials(User $user, SiteResource $resource, Site $site, Server $server): bool
    {
        return $resource->site_id === $site->id
            && $site->server_id === $server->id
            && $this->hasServerOwnerAccess($user, $server);
    }
}
