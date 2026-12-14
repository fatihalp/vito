<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpDomains;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class EnableSsl extends ServerTool
{
    protected string $description = 'Request a Let’s Encrypt certificate for a domain of a site, or check a pending domain again. The domain must already point to the server; follow its state with site-status.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'hostname' => $schema->string()->description('Domain of this site to secure. Defaults to the primary domain.'),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'hostname' => ['sometimes', 'string', 'max:253'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->confirmedSite($server, $user, $input);

        return app(McpDomains::class)->enableSsl($site, $user, $input['hostname'] ?? $site->domain);
    }
}
