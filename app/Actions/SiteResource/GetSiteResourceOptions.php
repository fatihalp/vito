<?php

namespace App\Actions\SiteResource;

use App\Enums\ServerRole;
use App\Enums\ServerStatus;
use App\Models\Server;
use App\Models\StorageProvider;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class GetSiteResourceOptions
{
    public function servers(Server $server, User $user): Collection
    {
        $servers = $user->isAdmin() ? Server::query() : $server->project->servers();

        return $servers
            ->where(fn (Builder $query) => $query
                ->whereIn('role', [ServerRole::DATABASE->value, ServerRole::CACHE->value])
                ->orWhere('id', $server->id))
            ->whereIn('status', [ServerStatus::READY->value, ServerStatus::UPDATING->value])
            ->with('services')
            ->orderBy('name')
            ->get();
    }

    public function storageProviders(Server $server, User $user): Collection
    {
        $storageProviders = $user->isAdmin()
            ? StorageProvider::query()
            : StorageProvider::getByProjectId($server->project_id, $user);

        return $storageProviders->orderBy('profile')->get();
    }
}
