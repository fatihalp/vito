<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpNginx;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class TestNginx extends ServerTool
{
    protected string $description = 'Test the Nginx configuration of the whole server with nginx -t. Nothing is changed or reloaded.';

    protected function rules(): array
    {
        return [];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $action = app(McpNginx::class);
        $nginx = $action->service($server);
        Gate::forUser($user)->authorize('view', $server);

        return $action->test($nginx);
    }
}
