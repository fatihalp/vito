<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpDeployments;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class UpdateDeploymentScript extends ServerTool
{
    protected string $description = 'Replace one deployment script of a site. The script runs as the dedicated system user of the site on the next deployment.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'name' => $schema->string()->description('Script name from read-deployment-script.')->required(),
            'script' => $schema->string()->max(50000)->required(),
            'restart_workers' => $schema->boolean()->description('Restart the site’s workers after a deployment. Keeps the current setting when omitted.'),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'name' => ['required', 'string', 'max:50'],
            'script' => ['required', 'string', 'max:50000'],
            'restart_workers' => ['sometimes', 'boolean'],
        ];
    }

    protected function auditArguments(array $arguments): array
    {
        return [...$arguments, 'script' => '[redacted]'];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->dedicatedSite($server, $user, $input);

        return app(McpDeployments::class)->updateScript($site, $input);
    }
}
