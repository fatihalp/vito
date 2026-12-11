<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerMcpToken extends AbstractModel
{
    protected $fillable = ['project_id', 'user_id', 'token_hash'];

    protected $hidden = ['token_hash'];

    protected $casts = ['project_id' => 'integer'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
