<?php

namespace App\Actions\Server;

use App\Http\Resources\ServerMcpLogResource;
use App\Mcp\ManagedServer;
use App\Models\Server;
use App\Models\User;

class GetMcpAccess
{
    private const int RECENT_LOG_LIMIT = 50;

    public function get(Server $server, User $user): ?array
    {
        if ($user->cannot('manageMcp', $server)) {
            return null;
        }

        return [
            'url' => route('servers.mcp', $server),
            'token_id' => $server->mcpTokens()->where('user_id', $user->id)->value('id'),
            'tool_categories' => ManagedServer::toolCategories(),
            'logs' => ServerMcpLogResource::collection(
                $server->mcpLogs()
                    ->where('project_id', $server->project_id)
                    ->latest()
                    ->limit(self::RECENT_LOG_LIMIT)
                    ->get()
            ),
        ];
    }
}
