<?php

namespace App\Actions\Database;

use App\Actions\SiteResource\GuardProvisionedDatabase;
use App\Enums\DatabaseStatus;
use App\Enums\DatabaseUserPermission;
use App\Models\Database;
use App\Models\Server;
use App\ValidationRules\AvailablePostgresNameRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateDatabase
{
    public function __construct(private GuardProvisionedDatabase $guard) {}

    public function create(Server $server, array $input): Database
    {
        $this->validate($server, $input);

        $existingUser = ! empty($input['user'])
            ? $server->databaseUsers()->findOrFail($input['existing_user_id'])
            : null;

        if ($existingUser) {
            $this->guard->user($existingUser, 'existing_user_id');
        }

        $database = new Database([
            'server_id' => $server->id,
            'charset' => $input['charset'],
            'collation' => $input['collation'],
            'name' => $input['name'],
        ]);

        
        $service = $server->database();

        
        $databaseHandler = $service->handler();
        $databaseHandler->create($database->name, $database->charset, $database->collation);
        $database->status = DatabaseStatus::READY;
        $database->save();

        if ($existingUser) {
            $existingUser->refresh();
            $existingUser->databases = array_values(array_unique([...$existingUser->databases ?? [], $database->name]));
            $existingUser->save();
            $databaseHandler->link($existingUser->username, $existingUser->host, [$database->name], $existingUser->permission->value);
        } elseif (! empty($input['username'])) {
            app(CreateDatabaseUser::class)->create($server, [
                'username' => $input['username'],
                'password' => $input['password'],
                'permission' => DatabaseUserPermission::PROTECTED->value,
            ], [$database->name]);
        }

        return $database;
    }

    private function validate(Server $server, array $input): void
    {
        $rules = [
            'name' => [
                'required',
                'alpha_dash',
                new AvailablePostgresNameRule,
                Rule::unique('databases', 'name')->where('server_id', $server->id)->whereNull('deleted_at'),
            ],
            'charset' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9_]+$/',
            ],
            'collation' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9._@-]+$/',
            ],
            'username' => [
                'nullable',
                'alpha_dash',
                new AvailablePostgresNameRule,
                Rule::unique('database_users', 'username')->where('server_id', $server->id)->whereNull('deleted_at'),
            ],
            'password' => [
                'required_with:username',
                'nullable',
                'string',
                'min:6',
                'max:128',
                'regex:/^[A-Za-z0-9!@#%^*()_+=\\-\\[\\]{}:,.?~\\/]+$/',
            ],
        ];
        if (isset($input['user']) && $input['user']) {
            $rules['existing_user_id'] = [
                'required',
                'integer',
                Rule::exists('database_users', 'id')->where('server_id', $server->id),
            ];
        }

        Validator::make($input, $rules)->validate();
    }
}
