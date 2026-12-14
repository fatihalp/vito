<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpCommands;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class RunCommand extends ServerTool
{
    protected string $description = 'Queue a shell command in the site directory as the dedicated system user of the site and return its execution ID. Read the result with command-output.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'command' => $schema->string()->max(5000)->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'command' => ['required', 'string', 'max:5000'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->dedicatedSite($server, $user, $input);

        return app(McpCommands::class)->run($site, $user, $input['command']);
    }
}
