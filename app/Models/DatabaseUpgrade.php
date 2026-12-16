<?php

namespace App\Models;

use App\Enums\DatabaseUpgradeStatus;
use App\Enums\NetworkServerStatus;
use App\SSH\PostgresLogicalReplication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatabaseUpgrade extends AbstractModel
{
    protected $fillable = [
        'project_id',
        'source_server_id',
        'target_server_id',
        'network_id',
        'owns_network',
        'mode',
        'source_version',
        'target_version',
        'username',
        'password',
        'status',
        'step',
        'message',
        'preflight',
        'configuration',
        'events',
        'caught_up_at',
        'finished_at',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'source_server_id' => 'integer',
        'target_server_id' => 'integer',
        'network_id' => 'integer',
        'owns_network' => 'boolean',
        'password' => 'encrypted',
        'status' => DatabaseUpgradeStatus::class,
        'preflight' => 'array',
        'configuration' => 'array',
        'events' => 'array',
        'caught_up_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Server::class, 'source_server_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Server::class, 'target_server_id');
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(Network::class);
    }

    public function replication(): PostgresLogicalReplication
    {
        return new PostgresLogicalReplication($this);
    }

    public function seeded(): bool
    {
        return $this->mode === 'seeded';
    }

    public function record(string $message, string $level = 'info'): void
    {
        $events = $this->events ?? [];
        $last = end($events);

        if (is_array($last) && ($last['message'] ?? null) === $message) {
            return;
        }

        $events[] = ['at' => now()->toIso8601String(), 'level' => $level, 'message' => $message];

        $this->update(['events' => array_slice($events, -200)]);
    }

    public function databases(): array
    {
        return array_values($this->preflight['databases'] ?? []);
    }

    public function subscriptionName(string $database): string
    {
        $index = array_search($database, array_column($this->databases(), 'name'), true);

        return 'vito_upgrade_'.$this->id.'_'.($index === false ? 0 : $index);
    }

    public function progress(): ?float
    {
        $tables = (int) ($this->configuration['tables'] ?? 0);
        $copied = $this->configuration['copied'] ?? null;

        return $tables > 0 && $copied !== null ? round(min((int) $copied, $tables) / $tables * 100, 1) : null;
    }

    public function address(Server $server): ?string
    {
        return $this->network?->servers()
            ->where('server_id', $server->id)
            ->where('status', NetworkServerStatus::ACTIVE)
            ->first()
            ?->address();
    }

    public static function forServer(Server $server, bool $activeOnly = true): ?self
    {
        return self::query()
            ->where(fn (Builder $query) => $query->where('source_server_id', $server->id)->orWhere('target_server_id', $server->id))
            ->when($activeOnly, fn (Builder $query) => $query->whereIn('status', array_map(
                fn (DatabaseUpgradeStatus $status): string => $status->value,
                array_filter(DatabaseUpgradeStatus::cases(), fn (DatabaseUpgradeStatus $status): bool => $status->isActive()),
            )))
            ->latest('id')
            ->first();
    }

    public function recentLogs(): array
    {
        return ServerLog::query()
            ->whereIn('server_id', array_filter([$this->source_server_id, $this->target_server_id]))
            ->where(fn ($query) => $query
                ->where('name', 'like', '%database-upgrade%')
                ->orWhere('name', 'like', '%vito-upgrade-'.$this->id.'%')
                ->orWhere('name', 'like', '%postgres-private-interface%'))
            ->where('created_at', '>=', $this->created_at)
            ->with('server:id,name')
            ->latest('id')
            ->limit(40)
            ->get()
            ->map(fn (ServerLog $log): array => [
                'id' => $log->id,
                'name' => $log->name,
                'server_id' => $log->server_id,
                'server_name' => $log->server?->name,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();
    }
}
