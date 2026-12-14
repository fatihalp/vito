<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpWorkers;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class CreateWorker extends ServerTool
{
    protected string $description = 'Create a background worker for a site. It runs in the site directory as the dedicated system user of the site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'name' => $schema->string()->max(255)->required(),
            'command' => $schema->string()->required(),
            'numprocs' => $schema->integer()->min(1)->max(McpWorkers::MAX_PROCESSES)->description('Number of processes. Defaults to 1.'),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'name' => ['required', 'string', 'max:255'],
            'command' => ['required', 'string', 'max:5000'],
            'numprocs' => ['sometimes', 'integer', 'between:1,'.McpWorkers::MAX_PROCESSES],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->dedicatedSite($server, $user, $input);

        return app(McpWorkers::class)->create($site, $user, $input);
    }
}
