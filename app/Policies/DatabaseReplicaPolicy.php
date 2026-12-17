<?php

namespace App\Policies;

use App\Models\DatabaseReplica;
use App\Models\Server;
use App\Models\User;
use App\Traits\HasRolePolicies;
use Illuminate\Auth\Access\HandlesAuthorization;

class DatabaseReplicaPolicy
{
    use HandlesAuthorization;
    use HasRolePolicies;

    public function viewAny(User $user, Server $server): bool
    {
        return $this->hasWriteAccess($user, $server->project) && $this->hasServerReadAccess($user, $server);
    }

    public function view(User $user, DatabaseReplica $replica): bool
    {
        return $replica->primary && $this->viewAny($user, $replica->primary);
    }

    public function create(User $user, Server $server): bool
    {
        return $this->canManageCluster($user, $server) && $server->isReady();
    }

    public function manage(User $user, Server $server): bool
    {
        return $this->canManageCluster($user, $server);
    }

    public function update(User $user, DatabaseReplica $replica): bool
    {
        return $this->canManageCluster($user, $replica->primary);
    }

    public function delete(User $user, DatabaseReplica $replica): bool
    {
        return $this->canManageCluster($user, $replica->primary);
    }
}
