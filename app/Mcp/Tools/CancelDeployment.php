<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpDeployments;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class CancelDeployment extends ServerTool
{
    protected string $description = 'Cancel a deployment that is in progress for a site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'deployment_id' => $schema->integer()->min(1)->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'deployment_id' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->confirmedSite($server, $user, $input);

        return app(McpDeployments::class)->cancel($site, $user, (int) $input['deployment_id']);
    }
}
