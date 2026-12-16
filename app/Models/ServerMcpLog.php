<?php

namespace App\Models;

use App\Enums\McpLogStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;

class ServerMcpLog extends AbstractModel
{
    use MassPrunable;

    public const int RETENTION_DAYS = 90;

    public const UPDATED_AT = null;

    protected $fillable = ['server_id', 'project_id', 'user_id', 'user_name', 'tool', 'site_id', 'arguments', 'status', 'ip_address'];

    protected $casts = [
        'server_id' => 'integer',
        'project_id' => 'integer',
        'user_id' => 'integer',
        'site_id' => 'integer',
        'arguments' => 'array',
        'status' => McpLogStatus::class,
    ];

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
