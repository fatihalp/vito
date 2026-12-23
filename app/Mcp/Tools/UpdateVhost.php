<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpNginx;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class UpdateVhost extends ServerTool
{
    private const int MAX_LENGTH = 65535;

    protected string $description = 'Replace the Nginx vhost of a site with a dedicated system user. The configuration is tested before the reload, and the previous file is restored when the test fails. Headers, limits, timeouts, redirects, and locations can be changed; root, alias, proxy_pass, certificates, logs, listen, and server_name can only be kept as they are.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'vhost' => $schema->string()->max(self::MAX_LENGTH)->description('Complete vhost content, including the unchanged parts from read-vhost.')->required(),
            'revision' => $schema->string()->pattern('^[a-f0-9]{64}$')->description('Revision returned by read-vhost.')->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'vhost' => ['required', 'string', 'max:'.self::MAX_LENGTH, 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
            'revision' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }

    protected function auditArguments(array $arguments): array
    {
        return [...$arguments, 'vhost' => '[redacted]'];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $action = app(McpNginx::class);
        $nginx = $action->service($server);
        $site = $this->dedicatedSite($server, $user, $input);

        return $action->updateVhost($site, $nginx, $input['vhost'], $input['revision']);
    }
}
