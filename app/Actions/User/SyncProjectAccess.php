<?php

namespace App\Actions\User;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Server;
use App\Models\User;
use App\Models\UserProject;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SyncProjectAccess
{
    public function revokeServer(Server $server): void
    {
        $memberships = UserProject::query()->where('project_id', $server->project_id)
            ->whereJsonContains('server_ids', $server->id)->lockForUpdate()->get();

        foreach ($memberships as $membership) {
            $membership->update(['server_ids' => array_values(array_diff($membership->server_ids, [$server->id]))]);
        }
    }

    public function handle(User $user, array $input): void
    {
        if (! array_key_exists('project_access', $input)) {
            return;
        }

        Validator::make($input, [
            'project_access' => ['array', 'list'],
            'project_access.*.project_id' => ['required', 'integer', 'distinct', Rule::exists(Project::class, 'id')],
            'project_access.*.server_ids' => ['present', 'nullable', 'array', 'list'],
            'project_access.*.server_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'project_access.*.role' => ['required', Rule::in([UserRole::OWNER, UserRole::ADMIN, UserRole::USER])],
        ])->validate();

        $access = $input['project_access'];
        $selected = collect($access)->keyBy('project_id');
        $memberships = $user->projectMemberships()->get();
        $projects = Project::query()->whereIn('id', $selected->keys()->merge($memberships->pluck('project_id'))->unique())
            ->orderBy('id')->lockForUpdate()->get(['id', 'name'])->keyBy('id');

        foreach ($memberships as $membership) {
            if ($membership->role === UserRole::OWNER && ($selected->get($membership->project_id)['role'] ?? null) !== UserRole::OWNER->value) {
                $hasAnotherOwner = UserProject::query()->where('project_id', $membership->project_id)
                    ->whereNotNull('user_id')->where('user_id', '!=', $user->id)->where('role', UserRole::OWNER)
                    ->lockForUpdate()->first(['id']) !== null;
                if (! $hasAnotherOwner) {
                    throw ValidationException::withMessages(['project_access' => 'Assign another owner to '.($projects->get($membership->project_id)?->name ?? 'this project').' before removing or changing its last owner.']);
                }
            }
        }

        $user->projectMemberships()->whereNotIn('project_id', $selected->keys())->delete();
        foreach ($access as $membership) {
            $project = $projects->get($membership['project_id']);
            $serverIds = $membership['server_ids'];
            if (! $project || ($serverIds !== null && ($membership['role'] !== UserRole::USER->value ||
                $project->servers()->where('is_self', false)->whereKey($serverIds)->lockForUpdate()->get(['id'])->count() !== count($serverIds)))) {
                throw ValidationException::withMessages(['project_access' => 'Select valid servers from the same project for a regular member.']);
            }

            $user->projectMemberships()->updateOrCreate(['project_id' => $project->id], [
                'role' => $membership['role'],
                'server_ids' => $serverIds === null ? null : array_map('intval', $serverIds),
            ]);
        }

        $user->unsetRelation('restrictedMemberships');

        if (! $selected->has($user->current_project_id)) {
            $user->current_project_id = $selected->keys()->first();
        }
    }
}
