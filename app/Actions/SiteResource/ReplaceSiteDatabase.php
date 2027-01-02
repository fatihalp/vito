<?php

namespace App\Actions\SiteResource;

use App\Actions\Database\CreateDatabase;
use App\Actions\Database\CreateDatabaseUser;
use App\Actions\Database\ResolveDefaultCharset;
use App\Enums\DatabaseUserPermission;
use App\Enums\SiteResourceStatus;
use App\Enums\SiteResourceType;
use App\Models\Database;
use App\Models\Server;
use App\Models\SiteResource;
use App\Services\Database\Database as DatabaseHandler;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReplaceSiteDatabase
{
    public function __construct(private SyncManagedEnvironment $environment) {}

    public function replace(SiteResource $resource, array $input): Database
    {
        $server = $this->connectedServer($resource);
        $handler = $server->database()->handler();
        $this->validate($server, $handler, $input);

        $site = $resource->site;
        $isLocal = $server->id === $site->server_id;
        $password = Str::password(32, symbols: false);

        $database = app(CreateDatabase::class)->create($server, [
            'name' => $input['database_name'],
            ...app(ResolveDefaultCharset::class)->resolve($handler, 'database_name'),
        ]);

        $databaseUser = app(CreateDatabaseUser::class)->create($server, [
            'username' => 'site_'.$site->id.'_'.Str::lower(Str::random(6)),
            'password' => $password,
            'permission' => DatabaseUserPermission::PROTECTED->value,
            'remote' => ! $isLocal,
            'host' => $isLocal ? null : ($site->server->local_ip ?: $site->server->ip),
        ], [$database->name]);

        DB::transaction(function () use ($resource, $database, $databaseUser, $password): void {
            $resource->configuration = [
                ...$resource->configuration,
                'database_id' => $database->id,
                'database_user_id' => $databaseUser->id,
            ];
            $resource->environment = [
                ...$resource->environment,
                'DB_DATABASE' => $database->name,
                'DB_USERNAME' => $databaseUser->username,
                'DB_PASSWORD' => $password,
            ];
            $resource->save();

            $this->environment->sync($resource->site);
        });

        return $database;
    }

    private function connectedServer(SiteResource $resource): Server
    {
        if ($resource->type !== SiteResourceType::DATABASE || $resource->status !== SiteResourceStatus::READY) {
            throw ValidationException::withMessages([
                'database_name' => 'Only a connected database resource can switch to a new database.',
            ]);
        }

        $handler = $resource->server?->database()?->handler();
        if (! $handler instanceof DatabaseHandler) {
            throw ValidationException::withMessages([
                'database_name' => 'The database server of this resource is no longer available.',
            ]);
        }

        return $resource->server;
    }

    private function validate(Server $server, DatabaseHandler $handler, array $input): void
    {
        Validator::make($input, [
            'database_name' => [
                'bail',
                'required',
                'alpha_dash',
                'max:63',
                Rule::unique('databases', 'name')->where('server_id', $server->id)->whereNull('deleted_at'),
                function (string $attribute, mixed $value, Closure $fail) use ($handler): void {
                    $existing = array_column($handler->getDatabases(), 0);
                    if (in_array((string) $value, $existing, true)) {
                        $fail('A database with this name already exists on the server. Choose a new name.');
                    }
                },
            ],
        ])->validate();
    }
}
