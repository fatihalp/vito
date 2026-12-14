<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpSites;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class SiteStatus extends ServerTool
{
    protected string $description = 'Read the installation progress, last error, domains, SSL state, connected resources, and server IP of a site.';

    public function schema(JsonSchema $schema): array
    {
        return ['site_id' => $schema->integer()->min(1)->required()];
    }

    protected function rules(): array
    {
        return ['site_id' => ['required', 'integer', 'min:1']];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->site($server, $user, (int) $input['site_id'], 'view');

        return app(McpSites::class)->status($site);
    }
}
