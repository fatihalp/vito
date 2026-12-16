<?php

namespace App\Actions\Server;

use App\Enums\McpLogStatus;
use App\Models\Server;
use App\Models\User;

class RecordMcpToolCall
{
    public function record(Server $server, User $user, string $tool, array $arguments, McpLogStatus $status): void
    {
        $server->mcpLogs()->create([
            'project_id' => $server->project_id,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'tool' => $tool,
            'site_id' => is_int($arguments['site_id'] ?? null) ? $arguments['site_id'] : null,
            'arguments' => $arguments,
            'status' => $status,
            'ip_address' => request()->ip(),
        ]);
    }
}
