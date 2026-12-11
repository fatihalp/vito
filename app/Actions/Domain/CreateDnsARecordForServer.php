<?php

namespace App\Actions\Domain;

use App\Models\DNSProvider;
use App\Models\Domain;
use App\Models\Server;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateDnsARecordForServer
{
    
    public function createIfRequested(Server $server, string $domainName, array $input): void
    {
        if (empty($input['create_dns_record']) || empty($input['dns_provider_id']) || empty($input['provider_domain_id'])) {
            return;
        }

        $dnsProvider = DNSProvider::find($input['dns_provider_id']);
        if (! $dnsProvider) {
            return;
        }

        if (auth()->check() && user()->cannot('update', $dnsProvider)) {
            throw ValidationException::withMessages([
                'dns_provider_id' => ['Unauthorized access to DNS provider.'],
            ]);
        }

        if ($dnsProvider->project_id !== null && $dnsProvider->project_id !== $server->project_id) {
            throw ValidationException::withMessages([
                'dns_provider_id' => ['This DNS provider does not belong to the server project.'],
            ]);
        }

        if (empty($server->ip)) {
            return;
        }

        $domain = Domain::where('dns_provider_id', $dnsProvider->id)
            ->where('project_id', $server->project_id)
            ->where('provider_domain_id', (string) $input['provider_domain_id'])
            ->first();

        if (! $domain) {
            $domain = $this->addDomain($dnsProvider, $server, (string) $input['provider_domain_id']);
        }

        if (! $domain) {
            return;
        }

        $hostname = strtolower(rtrim($domainName, '.'));
        $zone = strtolower($domain->domain);
        if ($hostname !== $zone && ! str_ends_with($hostname, '.'.$zone)) {
            throw ValidationException::withMessages([
                'provider_domain_id' => ['The hostname does not belong to the selected DNS zone.'],
            ]);
        }

        try {
            app(CreateDNSRecord::class)->create($domain, [
                'type' => 'A',
                'name' => $domainName,
                'content' => $server->ip,
                'ttl' => 1,
                'proxied' => (bool) ($input['dns_record_proxied'] ?? false),
            ]);
        } catch (ValidationException $e) {
            $messages = implode(' ', $e->errors()['record'] ?? []);
            if (str_contains(strtolower($messages), 'already exists')) {
                Log::info("DNS record for {$domainName} already exists on provider, proceeding.");

                return;
            }
            throw $e;
        }
    }

    
    private function addDomain(DNSProvider $dnsProvider, Server $server, string $providerDomainId): ?Domain
    {
        try {
            return app(AddDomain::class)->add($dnsProvider->user, $server->project, [
                'dns_provider_id' => $dnsProvider->id,
                'provider_domain_id' => $providerDomainId,
            ]);
        } catch (Throwable) {
            return null;
        }
    }
}
