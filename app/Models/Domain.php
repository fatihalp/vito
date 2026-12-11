<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Domain extends AbstractModel
{
    
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'dns_provider_id',
        'user_id',
        'project_id',
        'domain',
        'provider_domain_id',
        'metadata',
    ];

    protected $casts = [
        'dns_provider_id' => 'integer',
        'user_id' => 'integer',
        'project_id' => 'integer',
        'metadata' => 'array',
    ];

    public static function boot(): void
    {
        parent::boot();

        static::deleting(function (Domain $domain): void {
            $domain->records()->forceDelete();
        });
    }

    
    public function dnsProvider(): BelongsTo
    {
        return $this->belongsTo(DNSProvider::class)->withTrashed();
    }

    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    
    public function ssls(): HasMany
    {
        return $this->hasMany(Ssl::class);
    }

    
    public function records(): HasMany
    {
        return $this->hasMany(DNSRecord::class);
    }

    public function containsHostname(string $hostname): bool
    {
        $zone = strtolower(rtrim($this->domain, '.'));
        $hostname = strtolower(rtrim($hostname, '.'));

        return $hostname === $zone || str_ends_with($hostname, '.'.$zone);
    }

    
    public function syncDnsRecords(): void
    {
        $records = $this->dnsProvider->provider()->getRecords($this->provider_domain_id);

        DB::transaction(function () use ($records) {
            DNSRecord::where('domain_id', $this->id)->delete();

            foreach ($records as $recordData) {
                DNSRecord::create([
                    'domain_id' => $this->id,
                    'type' => $recordData['type'],
                    'name' => $recordData['name'],
                    'content' => $recordData['content'],
                    'ttl' => $recordData['ttl'] ?? 1,
                    'proxied' => $recordData['proxied'] ?? false,
                    'priority' => $recordData['priority'] ?? null,
                    'provider_record_id' => $recordData['id'],
                    'metadata' => $recordData,
                ]);
            }
        });
    }
}
