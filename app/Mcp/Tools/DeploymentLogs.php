<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpDeployments;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class DeploymentLogs extends ServerTool
{
    protected string $description = 'Read the current status and recent log lines for a site deployment.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'site_id' => $schema->integer()->min(1)->required(),
            'deployment_id' => $schema->integer()->min(1)->required(),
            'lines' => $schema->integer()->min(1)->max(1000)->description('Number of lines to read. Defaults to 100.'),
        ];
    }

    protected function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'min:1'],
            'deployment_id' => ['required', 'integer', 'min:1'],
            'lines' => ['sometimes', 'integer', 'between:1,1000'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->site($server, $user, (int) $input['site_id'], 'view');

        return app(McpDeployments::class)->logs($site, (int) $input['deployment_id'], (int) ($input['lines'] ?? 100));
    }
}
