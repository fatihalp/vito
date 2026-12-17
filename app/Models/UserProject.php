<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProject extends AbstractModel
{
    protected $table = 'user_project';

    protected $fillable = [
        'project_id',
        'user_id',
        'email',
        'role',
        'server_ids',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'user_id' => 'integer',
        'server_ids' => 'array',
        'role' => UserRole::class,
        'is_starred' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
