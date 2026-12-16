<?php

namespace App\Mcp\Tools;

use App\Actions\Server\RecordMcpToolCall;
use App\Enums\McpLogStatus;
use App\Models\Server;
use App\Models\Site;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
        $arguments = $request->all();
        $unexpectedArguments = array_keys(array_diff_key($arguments, $rules));
        $auditArguments = [
            ...$this->auditArguments(array_intersect_key($arguments, $rules)),
            ...($unexpectedArguments === [] ? [] : ['unexpected_arguments' => $unexpectedArguments]),
        ];
        $record = fn (McpLogStatus $status): null => app(RecordMcpToolCall::class)
            ->record($server, $user, $this->name(), $auditArguments, $status);

        if ($unexpectedArguments !== []) {
            $record(McpLogStatus::REJECTED);

            return Response::error('Unexpected tool arguments. Use only the arguments in the tool schema.');
        }

        try {
            $result = $this->execute($server, $user, $request->validate($rules));
        } catch (ValidationException|AuthorizationException $error) {
            $record(McpLogStatus::REJECTED);

            throw $error;
        } catch (ModelNotFoundException) {
            $record(McpLogStatus::REJECTED);

            return Response::error('The requested resource was not found on this server.');
        } catch (Throwable $error) {
            $record(McpLogStatus::FAILED);

            Log::error('MCP tool failed.', [
                'tool' => $this->name(),
                'server_id' => $server->id,
                'exception_type' => $error::class,
            ]);

            return Response::error('The operation failed. Check the resource status in Pure before retrying.');
        }

        $record(McpLogStatus::SUCCEEDED);

        return Response::structured($result);
    }

    abstract protected function rules(): array;

    abstract protected function execute(Server $server, User $user, array $input): array;

    protected function auditArguments(array $arguments): array
    {
        return $arguments;
    }

    protected function site(Server $server, User $user, int $siteId, string $ability): Site
    {
        $site = $server->sites()->whereKey($siteId)->firstOrFail();
        Gate::forUser($user)->authorize($ability, [$site, $server]);

        return $site;
    }

    protected function confirmedSite(Server $server, User $user, array $input, string $ability = 'update'): Site
    {
        $site = $this->site($server, $user, (int) $input['site_id'], $ability);

        if (strcasecmp($site->domain, $input['domain']) !== 0) {
            throw ValidationException::withMessages(['domain' => 'The site_id and domain refer to different sites. Check both with list-sites.']);
        }

        return $site;
    }

    protected function dedicatedSite(Server $server, User $user, array $input): Site
    {
        $site = $this->confirmedSite($server, $user, $input);

        if (! $site->isReady()) {
            throw ValidationException::withMessages(['site_id' => 'The site must finish its installation first. Check it with site-status.']);
        }

        if (! $site->hasDedicatedUser()) {
            throw ValidationException::withMessages(['site_id' => 'This site does not have a dedicated system user, so the change could affect other sites. Use the panel instead.']);
        }

        return $site;
    }

    protected function confirmedSiteSchema(JsonSchema $schema): array
    {
        return [
            'site_id' => $schema->integer()->min(1)->required(),
            'domain' => $schema->string()->description('Primary domain of the same site. The call is rejected when it does not match site_id.')->required(),
        ];
    }

    protected function confirmedSiteRules(): array
    {
        return ['site_id' => ['required', 'integer', 'min:1'], 'domain' => ['required', 'string', 'max:253']];
    }
}
