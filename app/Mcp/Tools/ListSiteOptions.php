<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpSites;
use App\Models\Server;
use App\Models\User;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class ListSiteOptions extends ServerTool
{
    protected string $description = 'List the site types, runtime versions, and source control IDs that create-site accepts on this server.';

    protected function rules(): array
    {
        return [];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        return app(McpSites::class)->options($server, $user);
    }
}
