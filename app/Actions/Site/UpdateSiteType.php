<?php

namespace App\Actions\Site;

use App\DTOs\SocketEventDTO;
use App\Enums\DeploymentStatus;
use App\Events\SocketEvent;
use App\Http\Resources\SiteResource;
use App\Models\Site;
use App\SiteTypes\Laravel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateSiteType
{
    public function canChangeToLaravel(Site $site): bool
    {
        return $site->isReady()
            && ! $site->isSelf()
            && in_array($site->type, ['php', 'php-blank'], true)
            && filled($site->php_version)
            && config('site.types.laravel.handler') === Laravel::class;
    }

    public function update(Site $site, array $input): void
    {
        Validator::make($input, [
            'type' => ['required', 'string', Rule::in([Laravel::id()])],
            'current_type' => ['required', 'string', Rule::in([$site->type])],
            'domain' => ['required', 'string', Rule::in([$site->domain])],
        ])->validate();

        if (! $this->canChangeToLaravel($site)) {
            throw ValidationException::withMessages(['type' => 'This site cannot be changed to Laravel.']);
        }

        $updated = $site->server->sites()
            ->whereKey($site->id)
            ->where('domain', $site->domain)
            ->where('type', $site->type)
            ->where('status', $site->status)
            ->where('updated_at', $site->getRawOriginal('updated_at'))
            ->whereDoesntHave('deployments', fn ($query) => $query->where('status', DeploymentStatus::DEPLOYING))
            ->update(['type' => Laravel::id()]);

        if (! $updated) {
            throw ValidationException::withMessages(['type' => 'The site changed or a deployment is running. Refresh the page and check deployment history.']);
        }

        SocketEvent::dispatch(new SocketEventDTO(
            projectId: $site->server->project_id,
            type: 'site.updated',
            data: new SiteResource($site->refresh()->loadForResource()),
        ));
    }
}
