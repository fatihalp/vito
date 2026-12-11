<?php

namespace App\Models;

use App\Enums\DeploymentStatus;
use App\Enums\DeploymentTrigger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deployment extends AbstractModel
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'deployment_script_id',
        'log_id',
        'commit_id',
        'commit_data',
        'status',
        'release',
        'active',
        'user_id',
        'trigger',
        'finished_at',
    ];

    protected $casts = [
        'site_id' => 'integer',
        'deployment_script_id' => 'integer',
        'log_id' => 'integer',
        'commit_data' => 'json',
        'active' => 'boolean',
        'status' => DeploymentStatus::class,
        'user_id' => 'integer',
        'trigger' => DeploymentTrigger::class,
        'finished_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Deployment $deployment): void {
            if ($deployment->finished_at === null && $deployment->isDirty('status') && $deployment->status !== DeploymentStatus::DEPLOYING) {
                $deployment->finished_at = now();
            }
        });

    }

    public function pruneOldReleases(): void
    {
        $site = $this->site;
        $keep = $site->type_data['modern_deployment_history'] ?? 10;
        $lastDeploymentToKeep = $site->deployments()->whereNotNull('release')->where('status', '!=', DeploymentStatus::DEPLOYING)->orderByDesc('id')->skip($keep)->first();

        if (! $lastDeploymentToKeep) {
            return;
        }

        $site->deployments()
            ->whereNotNull('release')
            ->where('active', false)
            ->where('status', '!=', DeploymentStatus::DEPLOYING)
            ->where('id', '<=', $lastDeploymentToKeep->id)
            ->get()
            ->each(fn (Deployment $deployment) => $deployment->removeRelease());
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function deploymentScript(): BelongsTo
    {
        return $this->belongsTo(DeploymentScript::class);
    }

    public function log(): BelongsTo
    {
        return $this->belongsTo(ServerLog::class, 'log_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getCommitIdShortAttribute(): ?string
    {
        return $this->commit_id ? substr($this->commit_id, 0, 7) : null;
    }

    public function scopeWithIsDuplicate(Builder $query): void
    {
        $query->addSelect(['is_duplicate' => static::query()
            ->from('deployments as earlier')
            ->selectRaw('1')
            ->whereColumn('earlier.site_id', 'deployments.site_id')
            ->whereColumn('earlier.commit_id', 'deployments.commit_id')
            ->whereColumn('earlier.id', '<', 'deployments.id')
            ->limit(1),
        ]);
    }

    public function isDuplicate(): bool
    {
        if (empty($this->commit_id)) {
            return false;
        }

        if (array_key_exists('is_duplicate', $this->attributes)) {
            return (bool) $this->attributes['is_duplicate'];
        }

        return static::query()
            ->where('site_id', $this->site_id)
            ->where('commit_id', $this->commit_id)
            ->where('id', '<', $this->id)
            ->exists();
    }

    public function path(): string
    {
        return $this->site->basePath().($this->release ? '/releases/'.$this->release : '');
    }

    public function removeRelease(): void
    {
        if ($this->release !== null && $this->release !== '') {
            $site = $this->site;
            $site->server->ssh($site->user)->exec('rm -rf '.escapeshellarg($this->path()));
            $this->release = null;
        }

        $this->save();
    }

    public function activate(): void
    {
        $this->site->deployments()->update(['active' => false]);
        $this->active = true;
        $this->save();
    }

    public function isDeploying(): bool
    {
        return $this->status === DeploymentStatus::DEPLOYING;
    }

    public function isCancelled(): bool
    {
        return $this->status === DeploymentStatus::CANCELLED;
    }

    public function pidFile(): string
    {
        $user = $this->site->user ?: $this->site->server->getSshUser();

        return home_path($user).'/.vito/deployments/'.$this->id.'.pid';
    }

    public function lockOwnerCacheKey(): string
    {
        return "deployment:{$this->id}:lock-owner";
    }

    public function duration(): ?int
    {
        if (! $this->finished_at) {
            return null;
        }

        return (int) abs($this->finished_at->diffInSeconds($this->created_at));
    }

    public function formattedDuration(): ?string
    {
        $duration = $this->duration();
        if ($duration === null) {
            return null;
        }

        $minutes = intdiv($duration, 60);
        $seconds = $duration % 60;

        return $minutes > 0 ? sprintf('%dm %02ds', $minutes, $seconds) : sprintf('%ds', $seconds);
    }
}
