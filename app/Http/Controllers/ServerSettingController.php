<?php

namespace App\Http\Controllers;

use App\Actions\Server\EditServer;
use App\Mcp\ManagedServer;
use App\Models\Server;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Middleware;
use Spatie\RouteAttributes\Attributes\Patch;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('servers/{server}/settings')]
#[Middleware(['auth'])]
class ServerSettingController extends Controller
{

    #[Get('/', name: 'server-settings')]
    public function index(Server $server): Response
    {
        $this->authorize('view', $server);

        $mcpAccess = request()->user()->can('manageMcp', $server) ? [
            'url' => route('servers.mcp', $server),
            'token_id' => $server->mcpToken()->value('id'),
            'tool_categories' => ManagedServer::toolCategories(),
        ] : null;

        return Inertia::render('server-settings/index', ['mcpAccess' => $mcpAccess]);
    }

    #[Patch('update', name: 'server-settings.update')]
    public function update(Request $request, Server $server): RedirectResponse
    {
        $this->authorize('updateSettings', $server);

        app(EditServer::class)->edit($server, $request->input());

        return back()->with('success', 'Changes saved successfully.');
    }
}
