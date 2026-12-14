<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpCommands;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class CommandOutput extends ServerTool
{
    protected string $description = 'Read the status and recent output of a command started on a site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'site_id' => $schema->integer()->min(1)->required(),
            'execution_id' => $schema->integer()->min(1)->required(),
            'lines' => $schema->integer()->min(1)->max(1000)->description('Number of lines to read. Defaults to 100.'),
        ];
    }

    protected function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'min:1'],
            'execution_id' => ['required', 'integer', 'min:1'],
            'lines' => ['sometimes', 'integer', 'between:1,1000'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->site($server, $user, (int) $input['site_id'], 'view');

        return app(McpCommands::class)->output($site, $user, (int) $input['execution_id'], (int) ($input['lines'] ?? 100));
    }
}
