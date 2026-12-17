<?php

namespace App\Policies;

use App\Models\DatabaseUpgrade;
use App\Models\Server;
use App\Models\User;
use App\Traits\HasRolePolicies;
use Illuminate\Auth\Access\HandlesAuthorization;

class DatabaseUpgradePolicy
{
    use HandlesAuthorization;
    use HasRolePolicies;

    public function viewAny(User $user, Server $server): bool
    {
        return $this->hasWriteAccess($user, $server->project) && $this->hasServerReadAccess($user, $server);
    }

    public function view(User $user, DatabaseUpgrade $upgrade): bool
    {
        return $upgrade->source && $this->viewAny($user, $upgrade->source);
    }

    public function create(User $user, Server $server): bool
    {
        return $this->canManageCluster($user, $server) && $server->isReady();
    }

    public function finish(User $user, DatabaseUpgrade $upgrade): bool
    {
        return $this->hasOwnerAccess($user, $upgrade->source?->project);
    }

    public function update(User $user, DatabaseUpgrade $upgrade): bool
    {
        return $this->canManageCluster($user, $upgrade->source);
    }

    public function delete(User $user, DatabaseUpgrade $upgrade): bool
    {
        return $this->canManageCluster($user, $upgrade->source);
    }
}
