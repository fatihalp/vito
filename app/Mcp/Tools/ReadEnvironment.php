<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpEnvironment;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class ReadEnvironment extends ServerTool
{
    protected string $description = 'Read a site’s configured .env file and its revision. Secret values are masked by default.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'site_id' => $schema->integer()->min(1)->required(),
            'reveal_secrets' => $schema->boolean()->description('Return the raw .env file and secret values when explicitly needed.'),
        ];
    }

    protected function rules(): array
    {
        return ['site_id' => ['required', 'integer', 'min:1'], 'reveal_secrets' => ['sometimes', 'boolean']];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $reveal = (bool) ($input['reveal_secrets'] ?? false);
        $site = $this->site($server, $user, (int) $input['site_id'], $reveal ? 'revealEnv' : 'view');

        return app(McpEnvironment::class)->read($site, $reveal);
    }
}
