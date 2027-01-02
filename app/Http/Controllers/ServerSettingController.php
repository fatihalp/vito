<?php

namespace App\Http\Controllers;

use App\Actions\Server\EditServer;
use App\Actions\Server\GetMcpAccess;
use App\Actions\Server\RotateServerKey;
use App\Models\Server;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Middleware;
use Spatie\RouteAttributes\Attributes\Patch;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('servers/{server}/settings')]
#[Middleware(['auth'])]
class ServerSettingController extends Controller
{
    #[Get('/', name: 'server-settings')]
    public function index(Request $request, Server $server, GetMcpAccess $mcpAccess): Response
    {
        $this->authorize('view', $server);

        return Inertia::render('server-settings/index', [
            'mcpAccess' => $mcpAccess->get($server, $request->user()),
        ]);
    }

    #[Patch('update', name: 'server-settings.update')]
    public function update(Request $request, Server $server): RedirectResponse
    {
        $this->authorize('updateSettings', $server);

        app(EditServer::class)->edit($server, $request->input());

        return back()->with('success', 'Changes saved successfully.');
    }

    #[Post('rotate-key', name: 'server-settings.rotate-key')]
    public function rotateKey(Server $server): RedirectResponse
    {
        $this->authorize('manage', $server);

        app(RotateServerKey::class)->start($server);

        return back()->with('info', 'The SSH key is being rotated.');
    }
}
