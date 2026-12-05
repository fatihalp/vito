<?php

namespace App\Actions\Database;

use App\Enums\SiteResourceType;
use App\Models\Server;
use App\Models\SiteResource;

class GetDatabaseSites
{
    public function forServer(Server $server): array
    {
        return SiteResource::query()
            ->where('server_id', $server->id)
            ->where('type', SiteResourceType::DATABASE->value)
            ->with('site.server')
            ->get()
            ->filter(fn (SiteResource $resource): bool => $resource->site !== null && isset($resource->configuration['database_id']))
            ->groupBy(fn (SiteResource $resource): int => (int) $resource->configuration['database_id'])
            ->map(fn ($resources): array => $resources
                ->map(fn (SiteResource $resource): string => $resource->site->server?->project_id === $server->project_id
                    ? $resource->site->domain
                    : 'A site in another project')
                ->unique()
                ->values()
                ->all())
            ->all();
    }
}
