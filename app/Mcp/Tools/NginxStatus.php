<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpNginx;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class NginxStatus extends ServerTool
{
    protected string $description = 'Read whether Nginx is running on this server and which version is installed.';

    protected function rules(): array
    {
        return [];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $action = app(McpNginx::class);
        $nginx = $action->service($server);
        Gate::forUser($user)->authorize('view', $server);

        return $action->status($server, $nginx);
    }
}
