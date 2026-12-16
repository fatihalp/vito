<?php

namespace App\Http\Controllers;

use App\Actions\Server\ManageMcpToken;
use App\Models\Server;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Middleware;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;
use Spatie\RouteAttributes\Attributes\WhereNumber;

#[Prefix('servers/{server}/settings/mcp-token')]
#[Middleware(['auth'])]
class ServerMcpTokenController extends Controller
{
    #[Post('/{tokenId}/reveal', name: 'server-settings.mcp-token.reveal')]
    #[WhereNumber('tokenId')]
    public function reveal(Request $request, Server $server, int $tokenId, ManageMcpToken $tokens): JsonResponse
    {
        $this->authorize('manageMcp', $server);

        return response()->json(['token' => $tokens->reveal($server, $request->user(), $tokenId)], headers: ['Cache-Control' => 'no-store']);
    }

    #[Put('/', name: 'server-settings.mcp-token.update')]
    public function update(Request $request, Server $server, ManageMcpToken $tokens): JsonResponse
    {
        $this->authorize('manageMcp', $server);

        return response()->json(
            $tokens->update($server, $request->user(), $request->only('token_id')),
            headers: ['Cache-Control' => 'no-store'],
        );
    }

    #[Delete('/', name: 'server-settings.mcp-token.destroy')]
    public function destroy(Request $request, Server $server, ManageMcpToken $tokens): JsonResponse
    {
        $this->authorize('manageMcp', $server);

        return response()->json(
            $tokens->update($server, $request->user(), $request->only('token_id'), revoke: true),
            headers: ['Cache-Control' => 'no-store'],
        );
    }
}
