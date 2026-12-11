<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpWorkers;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class ListWorkers extends ServerTool
{
    protected string $description = 'List the worker IDs, settings, and statuses on this server.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'worker_id' => $schema->integer()->min(1)->description('Filter by worker ID.'),
            'page' => $schema->integer()->min(1)->description('Page number, starting at 1.'),
        ];
    }

    protected function rules(): array
    {
        return ['worker_id' => ['sometimes', 'integer', 'min:1'], 'page' => ['sometimes', 'integer', 'between:1,10000']];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        return app(McpWorkers::class)->list(
            $server,
            $user,
            (int) ($input['page'] ?? 1),
            isset($input['worker_id']) ? (int) $input['worker_id'] : null,
        );
    }
}
