<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpWorkers;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class WorkerLogs extends ServerTool
{
    protected string $description = 'Read recent output from a worker on this server.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'worker_id' => $schema->integer()->min(1)->required(),
            'lines' => $schema->integer()->min(1)->max(1000)->description('Number of lines to read. Defaults to 100.'),
        ];
    }

    protected function rules(): array
    {
        return ['worker_id' => ['required', 'integer', 'min:1'], 'lines' => ['sometimes', 'integer', 'between:1,1000']];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        return app(McpWorkers::class)->logs($server, $user, (int) $input['worker_id'], (int) ($input['lines'] ?? 100));
    }
}
