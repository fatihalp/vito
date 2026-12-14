<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpCronJobs;
use App\Models\Server;
use App\Models\User;
use App\ValidationRules\CronRule;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class CreateCronJob extends ServerTool
{
    protected string $description = 'Create a cron job for a site. It runs in the site directory as the dedicated system user of the site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'command' => $schema->string()->required(),
            'frequency' => $schema->string()->description('Cron expression, for example * * * * *.')->required(),
            'name' => $schema->string()->max(255),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'command' => ['required', 'string', 'max:5000'],
            'frequency' => ['required', 'string', new CronRule],
            'name' => ['sometimes', 'string', 'max:255'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->dedicatedSite($server, $user, $input);

        return app(McpCronJobs::class)->create($site, $user, $input);
    }
}
