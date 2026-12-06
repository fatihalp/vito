<?php

namespace App\Actions\Site;

use App\DTOs\SocketEventDTO;
use App\Events\SocketEvent;
use App\Http\Resources\SiteResource;
use App\Models\Site;
use Illuminate\Support\Facades\Validator;

class UpdateSiteName
{
    public function update(Site $site, array $input): void
    {
        $validated = Validator::make($input, [
            'name' => ['present', 'nullable', 'string', 'max:100', 'not_regex:/[\r\n]/'],
        ])->validate();

        $name = trim($validated['name'] ?? '');
        $site->name = $name === '' ? null : $name;

        if (! $site->isDirty('name')) {
            return;
        }

        $site->save();

        SocketEvent::dispatch(new SocketEventDTO(
            projectId: $site->server->project_id,
            type: 'site.updated',
            data: new SiteResource($site->loadForResource()),
        ));
    }
}
