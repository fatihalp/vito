<?php

namespace App\Policies;

use App\Enums\ServerStatus;
use App\Models\Project;
use App\Models\Server;
use App\Models\User;
use App\Traits\HasRolePolicies;

class ServerPolicy
{
    use HasRolePolicies;

    public function viewAny(User $user, ?Project $project = null): bool
    {
        if (! $project) {
            return $user->allProjects()->exists();
        }

        return $this->hasReadAccess($user, $project);
    }

    public function view(User $user, Server $server): bool
    {
        return $this->hasReadAccess($user, $server->project);
    }

    public function checkPhpVersions(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user, Project $project): bool
    {
        return $this->hasWriteAccess($user, $project);
    }

    public function update(User $user, Server $server): bool
    {
        return $this->hasServerWriteAccess($user, $server) && $server->status !== ServerStatus::DISCONNECTED;
    }

    public function updateSettings(User $user, Server $server): bool
    {
        return $this->hasServerWriteAccess($user, $server);
    }

    public function manageMcp(User $user, Server $server): bool
    {
        return ! $server->is_self && ! $user->must_change_password && $this->hasServerOwnerAccess($user, $server);
    }

    public function start(User $user, Server $server): bool
    {
        return $this->hasServerWriteAccess($user, $server);
    }

    public function reboot(User $user, Server $server): bool
    {
        return $this->hasServerWriteAccess($user, $server);
    }

    public function delete(User $user, Server $server): bool
    {
        if ($server->is_self) {
            return false;
        }

        return $this->hasOwnerAccess($user, $server->project);
    }

    public function manage(User $user, Server $server): bool
    {
        return $this->hasServerWriteAccess($user, $server) && $server->isReady();
    }
}
