<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpSites;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class CreateDatabase extends ServerTool
{
    protected string $description = 'Create a new database and user on this server for one site and write the DB_* settings to its .env. Existing databases are never reused.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'name' => $schema->string()->description('New database name. Defaults to site_ followed by the site ID.'),
            'overwrite_environment' => $schema->boolean()->description('Replace DB_* settings that already exist in the site’s .env.'),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'name' => ['sometimes', 'string', 'regex:/\A[a-z][a-z0-9_]{0,62}\z/', Rule::notIn(['postgres', 'template0', 'template1'])],
            'overwrite_environment' => ['sometimes', 'boolean'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->dedicatedSite($server, $user, $input);

        return app(McpSites::class)->createDatabase($site, $user, $input);
    }
}
