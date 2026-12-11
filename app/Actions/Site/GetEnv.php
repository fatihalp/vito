<?php

namespace App\Actions\Site;

use App\Actions\SiteResource\SyncManagedEnvironment;
use App\Helpers\EnvParser;
use App\Models\Site;

class GetEnv
{
    public function __construct(private SyncManagedEnvironment $managedEnvironment) {}

    
    public function get(Site $site, ?string $path = null, bool $reveal = false, bool $withinSite = false): array
    {
        $resolvedPath = $site->resolveEnvPath($path);
        $env = $site->server->os()->readFile(
            $resolvedPath,
            within: $withinSite ? $site->path : null,
            user: $withinSite ? $site->user : null,
        );

        $parsed = EnvParser::parse($env);
        $variables = EnvParser::classify($parsed, $site->env_variables);
        $managed = $resolvedPath === $site->resolveEnvPath()
            ? $this->managedEnvironment->managed($site->loadMissing('resources'))
            : [];
        $variables = array_map(function (array $variable) use ($managed): array {
            $resource = $managed[$variable['key']]['resource'] ?? null;

            return $resource ? [...$variable, 'managed_by' => $resource] : $variable;
        }, $variables);

        if (! $reveal) {
            return [
                'variables' => EnvParser::isRepresentable($env, $parsed) ? EnvParser::maskSecrets($variables) : [],
            ];
        }

        return [
            'env' => $env,
            'variables' => $variables,
        ];
    }
}
