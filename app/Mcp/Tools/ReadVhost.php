<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpNginx;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class ReadVhost extends ServerTool
{
    protected string $description = 'Read the Nginx vhost of a site and its revision. When regenerated_by_panel is true, the panel rewrites the file on later domain, SSL, or site changes, so manual edits do not last.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'site_id' => $schema->integer()->min(1)->required(),
        ];
    }

    protected function rules(): array
    {
        return ['site_id' => ['required', 'integer', 'min:1']];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $action = app(McpNginx::class);
        $nginx = $action->service($server);
        $site = $this->site($server, $user, (int) $input['site_id'], 'update');

        return $action->readVhost($site, $nginx);
    }
}
