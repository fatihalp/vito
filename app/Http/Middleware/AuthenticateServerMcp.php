<?php

namespace App\Http\Middleware;

use App\Models\Server;
use App\Models\ServerMcpToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateServerMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = $request->bearerToken();
        $token = is_string($secret) && preg_match('/\Avito_mcp_[a-f0-9]{64}\z/', $secret)
            ? ServerMcpToken::query()
                ->with(['server.project', 'user'])
                ->where('server_id', $request->route('server'))
                ->first(['id', 'server_id', 'project_id', 'user_id', 'token_hash'])
            : null;

        if (! $token || ! hash_equals($token->token_hash, hash('sha256', $secret))
            || ! $token->server || $token->server->project_id !== $token->project_id
            || ! $token->user || ! Gate::forUser($token->user)->allows('manageMcp', $token->server)) {
            return response()->json(['message' => 'Invalid MCP token.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        Auth::setUser($token->user);
        $request->attributes->set(Server::class, $token->server);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
