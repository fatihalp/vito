<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpWorkers;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class ManageWorker extends ServerTool
{
    protected string $description = 'Start, stop, or restart a worker that belongs to a site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'worker_id' => $schema->integer()->min(1)->required(),
            'action' => $schema->string()->enum(McpWorkers::TRANSITIONS)->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'worker_id' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'string', Rule::in(McpWorkers::TRANSITIONS)],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->confirmedSite($server, $user, $input);

        return app(McpWorkers::class)->transition($site, $user, (int) $input['worker_id'], $input['action']);
    }
}
