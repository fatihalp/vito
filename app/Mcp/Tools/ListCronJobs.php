<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpCronJobs;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class ListCronJobs extends ServerTool
{
    protected string $description = 'List the cron jobs of a site.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'site_id' => $schema->integer()->min(1)->required(),
            'page' => $schema->integer()->min(1)->description('Page number, starting at 1.'),
        ];
    }

    protected function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'between:1,10000'],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->site($server, $user, (int) $input['site_id'], 'view');

        return app(McpCronJobs::class)->list($site, $user, (int) ($input['page'] ?? 1));
    }
}
