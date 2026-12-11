<?php

namespace App\Mcp\Tools;

use App\Models\Server;
use App\Models\Site;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class ListSites extends ServerTool
{
    protected string $description = 'List sites on this server and get their IDs for environment and deployment operations.';

    public function schema(JsonSchema $schema): array
    {
        return ['page' => $schema->integer()->min(1)->description('Page number, starting at 1.')];
    }

    protected function rules(): array
    {
        return ['page' => ['sometimes', 'integer', 'between:1,10000']];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        Gate::forUser($user)->authorize('viewAny', [Site::class, $server]);

        $sites = $server->sites()->orderBy('id')->simplePaginate(25, page: (int) ($input['page'] ?? 1));

        return [
            'sites' => $sites->getCollection()->map(fn (Site $site): array => [
                'id' => $site->id,
                'domain' => $site->domain,
                'name' => $site->name,
                'status' => $site->status->getText(),
                'status_color' => $site->status->getColor(),
                'suspended' => $site->isSuspended(),
            ])->all(),
            'next_page' => $sites->hasMorePages() ? $sites->currentPage() + 1 : null,
        ];
    }
}
