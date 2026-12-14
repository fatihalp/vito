<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpWorkers;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class UpdateWorker extends ServerTool
{
    protected string $description = 'Update an existing worker’s settings. Applying changes queues a worker restart. The command and directory can only be changed for workers that run as the dedicated user of their site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'worker_id' => $schema->integer()->min(1)->required(),
            'changes' => $schema->object([
                'name' => $schema->string(),
                'command' => $schema->string(),
                'directory' => $schema->string()->nullable(),
                'auto_start' => $schema->boolean(),
                'auto_restart' => $schema->boolean(),
                'numprocs' => $schema->integer()->min(1)->max(McpWorkers::MAX_PROCESSES),
            ])->description('Send only the settings that should change.')->required(),
        ];
    }

    protected function rules(): array
    {
        return ['worker_id' => ['required', 'integer', 'min:1'], 'changes' => ['required', 'array']];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        return app(McpWorkers::class)->update($server, $user, (int) $input['worker_id'], $input['changes']);
    }
}
