<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpDomains;
use App\Enums\HostedDomainType;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class AddDomain extends ServerTool
{
    protected string $description = 'Add an alias or redirect domain to a site with a Let’s Encrypt certificate. The domain must point to the server; follow its state with site-status.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'new_domain' => $schema->string()->description('Domain to add, without a scheme or path.')->required(),
            'type' => $schema->string()->enum([HostedDomainType::ALIAS->value, HostedDomainType::REDIRECT->value])->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'new_domain' => ['required', 'string', 'max:253'],
            'type' => ['required', 'string', Rule::in([HostedDomainType::ALIAS->value, HostedDomainType::REDIRECT->value])],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->confirmedSite($server, $user, $input);

        return app(McpDomains::class)->add($site, $user, $input);
    }
}
