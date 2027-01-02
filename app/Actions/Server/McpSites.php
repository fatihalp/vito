<?php

namespace App\Actions\Server;

use App\Actions\Site\CreateSite;
use App\Actions\Site\RetrySite;
use App\Actions\SiteResource\ConnectSiteResource;
use App\Enums\SiteResourceType;
use App\Models\Server;
use App\Models\Site;
use App\Models\SiteResource;
use App\Models\SourceControl;
use App\Models\User;
use App\SiteTypes\GoSite;
use App\SiteTypes\HtmlSite;
use App\SiteTypes\Laravel;
use App\SiteTypes\NodeSite;
use App\SiteTypes\RustSite;
use App\Tooling\GoTooling;
use App\Tooling\NodeTooling;
use App\Tooling\PnpmTooling;
use App\Tooling\RustTooling;
use App\Tooling\ToolingRegistry;
use App\Tooling\YarnTooling;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class McpSites
{
    public function __construct(
        private CreateSite $creator,
        private RetrySite $retrier,
        private ConnectSiteResource $connector,
    ) {}

    public static function creatableTypes(): array
    {
        return [Laravel::id(), HtmlSite::id(), NodeSite::id(), RustSite::id(), GoSite::id()];
    }

    public static function packageManagers(): array
    {
        return ['none', NodeTooling::id(), PnpmTooling::id(), YarnTooling::id()];
    }

    public function options(Server $server, User $user): array
    {
        Gate::forUser($user)->authorize('create', [Site::class, $server]);

        return [
            'types' => self::creatableTypes(),
            'php_versions' => $server->installedPHPVersions(),
            'node_versions' => NodeTooling::supportedVersions(),
            'rust_versions' => RustTooling::supportedVersions(),
            'go_versions' => GoTooling::supportedVersions(),
            'package_managers' => self::packageManagers(),
            'source_controls' => SourceControl::usableForServer($server, $user)
                ->orderBy('id')
                ->get()
                ->map(fn (SourceControl $sourceControl): array => [
                    'id' => $sourceControl->id,
                    'name' => $sourceControl->profile,
                    'provider' => $sourceControl->provider,
                ])
                ->all(),
        ];
    }

    public function create(Server $server, User $user, array $input): Site
    {
        Gate::forUser($user)->authorize('create', [Site::class, $server]);

        if (isset($input['port']) && $server->sites()->where('port', $input['port'])->exists()) {
            throw ValidationException::withMessages(['port' => 'Another site on this server already uses this port.']);
        }

        return $this->creator->create($server, $this->withDefaults($input));
    }

    public function summary(Site $site): array
    {
        return [
            'id' => $site->id,
            'domain' => $site->domain,
            'name' => $site->name,
            'status' => $site->status->getText(),
            'status_color' => $site->status->getColor(),
            'suspended' => $site->isSuspended(),
        ];
    }

    public function status(Site $site): array
    {
        return [
            ...$this->summary($site),
            'type' => $site->type,
            'url' => $site->getUrl(),
            'server_ip' => $site->server->ip,
            'repository' => $site->repository,
            'branch' => $site->branch,
            'php_version' => $site->php_version,
            'progress' => $site->progress,
            'progress_step' => $site->progress_step,
            'last_error' => $site->last_error,
            'dedicated_user' => $site->hasDedicatedUser(),
            'domains' => $site->hostedDomains()->with('ssl')->orderBy('id')->get()->map(McpDomains::summary(...))->all(),
            'resources' => $site->resources()->orderBy('id')->get()->map($this->resourceSummary(...))->all(),
        ];
    }

    public function retryInstallation(Site $site): array
    {
        if (! $site->isInstallationFailed()) {
            throw ValidationException::withMessages(['site_id' => 'Only a failed installation can be retried.']);
        }

        return $this->summary($this->retrier->retry($site));
    }

    public function createDatabase(Site $site, User $user, array $input): array
    {
        Gate::forUser($user)->authorize('create', [SiteResource::class, $site, $site->server, SiteResourceType::DATABASE]);
        $name = $input['name'] ?? 'site_'.$site->id;

        $resource = Cache::lock("mcp:database:{$site->server_id}", 300)->get(function () use ($site, $name, $input): SiteResource {
            $this->ensureDatabaseIsNew($site->server, $name);

            return $this->connector->connect($site, [
                'type' => SiteResourceType::DATABASE->value,
                'server_id' => $site->server_id,
                'database_name' => $name,
                'confirm_overwrite' => $input['overwrite_environment'] ?? false,
            ]);
        });

        if (! $resource) {
            throw ValidationException::withMessages(['site_id' => 'Another database is being created on this server.']);
        }

        return ['database' => $name, ...$this->resourceSummary($resource)];
    }

    private function ensureDatabaseIsNew(Server $server, string $name): void
    {
        $service = $server->database();

        if (! $service) {
            throw ValidationException::withMessages(['site_id' => 'This server has no database service.']);
        }

        $isTracked = $server->databases()->where('name', $name)->exists();

        if ($isTracked || in_array($name, array_column($service->handler()->getDatabases(), 0), true)) {
            throw ValidationException::withMessages(['name' => "The database {$name} already exists on this server. Choose another name."]);
        }
    }

    private function resourceSummary(SiteResource $resource): array
    {
        return [
            'type' => $resource->type->getText(),
            'status' => $resource->status->getText(),
            'status_color' => $resource->status->getColor(),
            'environment_keys' => array_keys($resource->environment),
        ];
    }

    private function withDefaults(array $input): array
    {
        $formDefaults = collect(config("site.types.{$input['type']}.form"))
            ->whereNotNull('default')
            ->pluck('default', 'name')
            ->all();
        $input = array_replace($formDefaults, $input, ['domain' => Str::lower($input['domain'])]);

        $packageManager = ToolingRegistry::find($input['package_manager'] ?? 'none');
        if ($packageManager !== null) {
            $input[$packageManager::typeDataKey()] ??= $packageManager::supportedVersions()[0];
        }

        return $input;
    }
}
