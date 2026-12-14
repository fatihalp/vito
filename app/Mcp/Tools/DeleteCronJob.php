<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpCronJobs;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class DeleteCronJob extends ServerTool
{
    protected string $description = 'Delete a cron job that belongs to a site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'cron_job_id' => $schema->integer()->min(1)->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'cron_job_id' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->dedicatedSite($server, $user, $input);

        return app(McpCronJobs::class)->delete($site, $user, (int) $input['cron_job_id']);
    }
}
