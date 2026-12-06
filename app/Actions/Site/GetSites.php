<?php

namespace App\Actions\Site;

use App\Models\Server;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

class GetSites
{
    public function get(Server $server, array $input, int $perPage = 10): Collection
    {
        $validated = $this->validate($input);

        $sitesQuery = $server->sites()->forResource();

        if (filled($validated['query'] ?? null)) {
            $sitesQuery->matchingNameOrDomain($validated['query']);
        }

        return $sitesQuery
            ->forPage($validated['page'] ?? 1, $perPage)
            ->get();
    }

    public function getGlobal(User $user, array $input, ?int $currentServerId = null, int $perPage = 10): Collection
    {
        $validated = $this->validate($input);
        $accessibleProjectIds = $user->allProjects()->pluck('id');

        $sitesQuery = Site::query()
            ->forResource()
            ->whereHas('server', function (Builder $servers) use ($accessibleProjectIds): void {
                $servers->whereIn('project_id', $accessibleProjectIds);
            });

        if (filled($validated['query'] ?? null)) {
            $query = $validated['query'];
            $sitesQuery->where(function (Builder $sites) use ($query): void {
                $sites->matchingNameOrDomain($query)
                    ->orWhereHas('server', function (Builder $servers) use ($query): void {
                        $servers->where('name', 'like', "%{$query}%");
                    });
            });
        }

        if ($currentServerId) {
            $sitesQuery->orderByRaw('CASE WHEN server_id = ? THEN 0 ELSE 1 END', [$currentServerId]);
        }

        $sitesQuery->orderBy('domain', 'asc');

        return $sitesQuery
            ->forPage($validated['page'] ?? 1, $perPage)
            ->get();
    }

    private function validate(array $input): array
    {
        return Validator::make($input, [
            'query' => [
                'nullable',
                'string',
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'current_server_id' => [
                'nullable',
                'integer',
            ],
        ])->validate();
    }
}
