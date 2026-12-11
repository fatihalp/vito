<?php

namespace App\Mcp\Tools;

use App\Models\Server;
use App\Models\Site;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Throwable;

abstract class ServerTool extends Tool
{
    final public function handle(Request $request): Response|ResponseFactory
    {
        $server = request()->attributes->get(Server::class);
        $user = request()->user();

        if (! $server instanceof Server || ! $user instanceof User) {
            return Response::error('MCP authentication is required.');
        }

        $rules = $this->rules();
        if (array_diff_key($request->all(), $rules) !== []) {
            return Response::error('Unexpected tool arguments. Use only the arguments in the tool schema.');
        }

        try {
            return Response::structured($this->execute($server, $user, $request->validate($rules)));
        } catch (ValidationException|AuthorizationException $error) {
            throw $error;
        } catch (ModelNotFoundException) {
            return Response::error('The requested resource was not found on this server.');
        } catch (Throwable $error) {
            Log::error('MCP tool failed.', [
                'tool' => $this->name(),
                'server_id' => $server->id,
                'exception_type' => $error::class,
            ]);

            return Response::error('The operation failed. Check the resource status in Pure before retrying.');
        }
    }

    abstract protected function rules(): array;

    abstract protected function execute(Server $server, User $user, array $input): array;

    protected function site(Server $server, User $user, int $siteId, string $ability): Site
    {
        $site = $server->sites()->whereKey($siteId)->firstOrFail();
        Gate::forUser($user)->authorize($ability, [$site, $server]);

        return $site;
    }
}
