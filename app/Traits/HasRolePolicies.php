<?php

namespace App\Traits;

use App\Enums\UserRole;
use App\Enums\ServerStatus;
use App\Models\Project;
use App\Models\Server;
use App\Models\User;

trait HasRolePolicies
{
    protected function canAccessServer(User $user, Server $server): bool
    {
        $allowed = $user->serverRestrictions()[$server->project_id] ?? null;

        return ($allowed === null || in_array($server->id, $allowed, true))
            && $this->hasReadAccess($user, $server->project);
    }

    protected function hasServerReadAccess(User $user, Server $server): bool
    {
        return $this->canAccessServer($user, $server)
            && ($server->isReady() || $server->status === ServerStatus::DISCONNECTED);
    }

    protected function hasServerWriteAccess(User $user, Server $server): bool
    {
        return $this->canAccessServer($user, $server) && (! $server->is_self || $user->isAdmin());
    }

    protected function canManageCluster(User $user, ?Server $server): bool
    {
        return $server && $this->hasWriteAccess($user, $server->project) && $this->hasServerWriteAccess($user, $server);
    }

    protected function hasServerOwnerAccess(User $user, Server $server): bool
    {
        return $this->hasOwnerAccess($user, $server->project) && (! $server->is_self || $user->isAdmin());
    }

    protected function hasReadAccess(User $user, ?Project $project): bool
    {
        if (! $project) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $project->hasRoles($user, [
            UserRole::OWNER,
            UserRole::ADMIN,
            UserRole::USER,
        ]);
    }

    protected function hasWriteAccess(User $user, ?Project $project): bool
    {
        return $this->hasReadAccess($user, $project) && ! isset($user->serverRestrictions()[$project->id]);
    }

    protected function hasOwnerAccess(User $user, ?Project $project): bool
    {
        if (! $project) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $project->hasRoles($user, [
            UserRole::OWNER,
        ]);
    }
}
