<?php

namespace App\Actions\Site;

use App\Actions\Projects\GetProjectScope;
use App\Jobs\Site\MeasureSiteDiskUsage;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class GetSiteDiskUsage
{
    public function get(User $user, array $input): array
    {
        $validated = Validator::make($input, [
            'sites' => ['required', 'array', 'list', 'max:50'],
            'sites.*' => ['integer', 'min:1', 'distinct'],
        ])->validate();

        $projects = app(GetProjectScope::class)->ids($user);
        $sites = Site::query()
            ->select(['id', 'server_id', 'isolated_user_id', 'user', 'domain', 'path', 'status', 'type_data'])
            ->whereKey($validated['sites'])
            ->withWhereHas('server', fn ($query) => $query->withoutTrashed()
                ->whereIn('project_id', $projects)
                ->select(['id', 'project_id', 'status', 'is_self']))
            ->with('isolatedUser:id,server_id,username')
            ->get()
            ->filter(fn (Site $site) => $site->server && $this->canMeasure($site));

        if ($sites->isEmpty()) {
            return [];
        }

        $keys = $sites->mapWithKeys(fn (Site $site) => [$site->id => $this->key($site)]);
        $cached = Cache::many($keys->values()->all());
        $usage = [];
        foreach ($sites as $site) {
            $key = $keys[$site->id];
            if ($cached[$key] === null && Cache::add($key, 'pending', 300)) {
                MeasureSiteDiskUsage::dispatch($site->id, $site->server_id, $key);
            }

            $usage[$site->id] = $cached[$key] ?? 'pending';
        }

        return $usage;
    }

    public function measure(int $siteId, int $serverId, string $key): void
    {
        $site = Site::query()->with('server')->where('server_id', $serverId)->find($siteId);
        if (! $site?->server || ! $this->canMeasure($site) || $key !== $this->key($site) || is_array(Cache::get($key))) {
            return;
        }

        $output = $site->server->ssh($site->user)->exec(
            view('ssh.site.disk-usage', ['path' => $site->basePath()]),
            timeout: 55,
            outputLimit: 4096,
        );

        if (! preg_match('/\A([0-9]+)\t/', $output, $matches)) {
            throw new RuntimeException('Invalid site disk usage output.');
        }

        $expiresAt = now()->addHour();
        Cache::put($key, ['bytes' => (int) $matches[1] * 1024, 'expires_at' => $expiresAt->timestamp], $expiresAt);
    }

    private function canMeasure(Site $site): bool
    {
        if (! $site->isReady() || $site->server->trashed() || ! $site->server->isReady() || blank($site->path)) {
            return false;
        }

        if ($site->isolated_user_id && $site->isolatedUser?->server_id !== $site->server_id) {
            return false;
        }

        if ($site->user === 'root' || ! preg_match('/\A[a-z_][a-z0-9_-]*\z/i', (string) $site->user)) {
            return false;
        }

        if ($site->isSelf()) {
            return $site->server->is_self && $site->basePath() === base_path() && base_path() !== '/';
        }

        return preg_match('/\A[a-z0-9_-][a-z0-9._-]*\z/i', $site->domain)
            && $site->basePath() === home_path($site->user).'/'.$site->domain;
    }

    private function key(Site $site): string
    {
        return "site-size:{$site->server->project_id}:{$site->server_id}:{$site->id}:".hash('sha256', $site->basePath());
    }
}
