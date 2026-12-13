<?php

namespace App\Actions\Database;

use App\Actions\SiteResource\GuardProvisionedDatabase;
use App\Enums\DatabaseUserPermission;
use App\Models\DatabaseUser;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UpdateDatabaseUser
{
    public function __construct(private GuardProvisionedDatabase $guard) {}

    
    public function update(DatabaseUser $databaseUser, array $input): DatabaseUser
    {
        $this->guard->user($databaseUser);
        $this->validate($input);

        $oldPermission = $databaseUser->permission;
        $newPassword = $input['password'] ?? null;
        $permissionChanged = false;

        if ($newPassword) {
            $databaseUser->password = $newPassword;
        }

        if ($input['permission'] !== $oldPermission->value) {
            $databaseUser->permission = $input['permission'];
            $permissionChanged = true;
        }

        if ($newPassword) {
            
            $service = $databaseUser->server->database();

            
            $databaseHandler = $service->handler();
            $databaseHandler->updateUser($databaseUser->username, $newPassword);
        }

        $databaseUser->save();

        if ($permissionChanged) {
            $this->updatePermissions($databaseUser);
        }

        return $databaseUser;
    }

    private function validate(array $input): void
    {
        $rules = [];

        if (isset($input['password'])) {
            $rules['password'] = [
                'required',
                'min:6',
                'max:128',
                'regex:/^[A-Za-z0-9!@#%^*()_+=\\-\\[\\]{}:,.?~\\/]+$/',
            ];
        }

        $rules['permission'] = [
            'required',
            Rule::in(array_map(fn ($case) => $case->value, DatabaseUserPermission::cases())),
        ];

        Validator::make($input, $rules)->validate();
    }

    private function updatePermissions(DatabaseUser $databaseUser): void
    {
        if (count($databaseUser->databases) === 0) {
            return;
        }

        
        $service = $databaseUser->server->database();

        
        $databaseHandler = $service->handler();

        $databaseHandler->unlink($databaseUser->username, $databaseUser->host);

        $databaseHandler->link(
            $databaseUser->username,
            $databaseUser->host,
            $databaseUser->databases,
            $databaseUser->permission->value
        );
    }
}
