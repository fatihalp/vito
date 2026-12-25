<?php

namespace App\Actions\Projects;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LeaveProject
{
    public function leave(Project $project, User $user): void
    {
        $membership = $project->users()
            ->where(fn ($query) => $query
                ->where('user_id', $user->id)
                ->orWhere(fn ($query) => $query->whereNull('user_id')->where('email', $user->email)))
            ->first();

        if ($membership === null) {
            abort(404);
        }

        if ($membership->role === UserRole::OWNER) {
            throw ValidationException::withMessages([
                'project' => 'The owner cannot leave the project. Transfer the ownership or delete the project instead.',
            ]);
        }

        $membership->delete();
    }
}
