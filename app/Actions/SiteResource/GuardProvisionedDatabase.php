<?php

namespace App\Actions\SiteResource;

use App\Enums\SiteResourceType;
use App\Models\DatabaseUser;
use App\Models\SiteResource;
use Illuminate\Validation\ValidationException;

class GuardProvisionedDatabase
{
    public function user(DatabaseUser $user, string $field = 'database_user'): void
    {
        if ($this->isReferenced($user->server_id, 'database_user_id', $user->id)) {
            throw ValidationException::withMessages([
                $field => 'Disconnect the site resource before changing its Vito-managed database user.',
            ]);
        }
    }

    private function isReferenced(int $serverId, string $key, int $id): bool
    {
        return SiteResource::query()
            ->where('server_id', $serverId)
            ->where('type', SiteResourceType::DATABASE->value)
            ->get()
            ->contains(fn (SiteResource $resource): bool => (int) ($resource->configuration[$key] ?? 0) === $id);
    }
}
