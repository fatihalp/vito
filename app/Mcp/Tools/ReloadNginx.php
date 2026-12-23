<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpNginx;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class ReloadNginx extends ServerTool
{
    protected string $description = 'Test the Nginx configuration of the whole server and reload it only when the test passes. A reload applies to every site on the server; update-vhost already reloads.';

    protected function rules(): array
    {
        return [];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $action = app(McpNginx::class);
        $nginx = $action->service($server);
        Gate::forUser($user)->authorize('manage', $server);

        return $action->reload($server, $nginx);
    }
}
