<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpNginx;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class NginxLogs extends ServerTool
{
    protected string $description = 'Read recent lines from the Nginx access or error log of a site. Returns null when the log file does not exist.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'site_id' => $schema->integer()->min(1)->required(),
            'type' => $schema->string()->enum(McpNginx::LOG_TYPES)->required(),
            'lines' => $schema->integer()->min(1)->max(1000)->description('Number of lines to read. Defaults to 100.'),
        ];
    }

    protected function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'string', Rule::in(McpNginx::LOG_TYPES)],
            'lines' => ['sometimes', 'integer', 'between:1,1000'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $action = app(McpNginx::class);
        $action->service($server);
        $site = $this->site($server, $user, (int) $input['site_id'], 'view');

        return $action->logs($site, $input['type'], (int) ($input['lines'] ?? 100));
    }
}
