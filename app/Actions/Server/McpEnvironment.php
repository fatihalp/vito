<?php

namespace App\Actions\Server;

use App\Actions\Site\GetEnv;
use App\Actions\Site\UpdateEnv;
use App\Enums\EnvVersionSource;
use App\Helpers\EnvParser;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class McpEnvironment
{
    public function __construct(private GetEnv $reader, private UpdateEnv $writer) {}

    public function read(Site $site, bool $revealSecrets): array
    {
        $this->validateTarget($site);
        $data = $this->reader->get($site, reveal: true, withinSite: true);
        $revision = UpdateEnv::revision($site, $data['env']);

        if ($revealSecrets) {
            return ['revision' => $revision, ...$data];
        }

        return [
            'revision' => $revision,
            'variables' => EnvParser::isRepresentable($data['env'], EnvParser::parse($data['env']))
                ? EnvParser::maskSecrets($data['variables'])
                : [],
        ];
    }

    public function update(Site $site, User $user, array $input): array
    {
        $this->validateTarget($site);
        $saved = Cache::lock("mcp:env:{$site->id}", 300)->get(function () use ($site, $user, $input): bool {
            $this->writer->update(
                $site,
                array_intersect_key($input, ['env' => true]),
                $user,
                EnvVersionSource::MCP,
                expectedRevision: $input['revision'],
                changes: array_column($input['changes'] ?? [], 'value', 'key'),
            );

            return true;
        });

        if (! $saved) {
            throw ValidationException::withMessages(['site_id' => 'A .env update is already running for this site.']);
        }

        return ['site_id' => $site->id, 'updated' => true];
    }

    private function validateTarget(Site $site): void
    {
        if (! $site->isReady() || ! $site->path || ! $site->user) {
            throw ValidationException::withMessages(['site_id' => 'The site must be ready and have a configured directory and user.']);
        }
    }
}
