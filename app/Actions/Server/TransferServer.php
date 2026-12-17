<?php

namespace App\Actions\Server;

use App\Actions\User\SyncProjectAccess;
use App\Models\NetworkServer;
use App\Models\Project;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransferServer
{
    
    public function transfer(User $user, Server $server, array $input): Server
    {
        return DB::transaction(function () use ($user, $server, $input): Server {
            $server = Server::query()->whereKey($server->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('delete', $server);
            $this->validate($user, $server, $input);

            $project = Project::query()->findOrFail($input['project_id']);
            Gate::forUser($user)->authorize('create', [Server::class, $project]);

            if ($server->project_id === $project->id) {
                return $server;
            }

            if (NetworkServer::query()->where('server_id', $server->id)->exists()) {
                throw ValidationException::withMessages([
                    'project_id' => 'Remove the server from its networks and wait for removal to complete before transferring it.',
                ]);
            }

            app(SyncProjectAccess::class)->revokeServer($server);
            $server->mcpTokens()->delete();
            $server->project_id = $project->id;
            $server->save();

            return $server;
        });
    }

    private function validate(User $user, Server $server, array $input): void
    {
        $rules = [
            'project_id' => [
                'required',
                Rule::in($user->allProjects()->pluck('id')->toArray()),
            ],
        ];

        Validator::make($input, $rules)->after(function ($validator) use ($server): void {
            if ($server->siteResources()->exists() || $server->sites()->whereHas('resources')->exists()) {
                $validator->errors()->add('project_id', 'Disconnect all site resources before transferring this server.');
            }
        })->validate();
    }
}
