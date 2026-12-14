<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpSites;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class RetrySiteInstallation extends ServerTool
{
    protected string $description = 'Retry the failed installation of a site from the step that failed.';

    public function schema(JsonSchema $schema): array
    {
        return $this->confirmedSiteSchema($schema);
    }

    protected function rules(): array
    {
        return $this->confirmedSiteRules();
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        return app(McpSites::class)->retryInstallation($this->confirmedSite($server, $user, $input));
    }
}
