<?php

namespace App\Actions\Domain;

use App\Models\DNSProvider;
use App\Models\Domain;
use App\Models\Server;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CreateDnsARecordForServer
{
    
    public function createIfRequested(Server $server, string $domainName, array $input): void
    {
        if (empty($input['create_dns_record']) || empty($input['dns_provider_id']) || empty($input['provider_domain_id'])) {
            return;
        }

        $dnsProvider = DNSProvider::find($input['dns_provider_id']);
        if (! $dnsProvider?->connected) {
            throw ValidationException::withMessages([
                'create_dns_record' => 'Select a connected DNS provider.',
            ]);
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

        if (! filter_var($server->ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            throw ValidationException::withMessages([
                'create_dns_record' => 'The server needs an IPv4 address to configure an A record.',
            ]);
        }

        $hostname = strtolower(rtrim($domainName, '.'));
        $zoneId = (string) $input['provider_domain_id'];
        $proxied = (bool) ($input['dns_record_proxied'] ?? false);
        $lockKey = "site-dns:{$dnsProvider->provider}:{$zoneId}:{$hostname}";

        try {
            Cache::lock($lockKey, 120)->block(3, function () use ($server, $dnsProvider, $zoneId, $hostname, $proxied): void {
                DB::transaction(function () use ($server, $dnsProvider, $zoneId, $hostname, $proxied): void {
                    $domain = $this->getDomain($dnsProvider, $server, $zoneId, $hostname);
                    $this->pointToServer($domain, $hostname, $server->ip, $proxied);
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'create_dns_record' => 'Another request is configuring DNS for this hostname. Try again.',
            ]);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['create_dns_record' => $e->validator->errors()->first()]);
        }
    }

    private function getDomain(DNSProvider $dnsProvider, Server $server, string $zoneId, string $hostname): Domain
    {
        return Domain::query()
            ->where('dns_provider_id', $dnsProvider->id)
            ->where('project_id', $server->project_id)
            ->where('provider_domain_id', $zoneId)
            ->first() ?? app(AddDomain::class)->add($dnsProvider->user, $server->project, [
                'dns_provider_id' => $dnsProvider->id,
                'provider_domain_id' => $zoneId,
            ], $hostname);
    }

    private function pointToServer(Domain $domain, string $hostname, string $ip, bool $proxied): void
    {
        if (! $domain->containsHostname($hostname)) {
            throw ValidationException::withMessages([
                'provider_domain_id' => 'The hostname does not belong to the selected DNS zone.',
            ]);
        }

        try {
            $records = $domain->dnsProvider->provider()->getRecords($domain->provider_domain_id, $hostname);
        } catch (ConnectionException|RuntimeException $e) {
            throw ValidationException::withMessages(['record' => 'Unable to check existing DNS records. '.$e->getMessage()]);
        }

        $matches = array_values(array_filter($records, fn (array $record): bool => in_array($record['type'], ['A', 'CNAME'], true)
            && strtolower(rtrim($record['name'], '.')) === $hostname));

        if (count($matches) > 1) {
            throw ValidationException::withMessages([
                'record' => 'Multiple A or CNAME records exist for this hostname. Review them in DNS management.',
            ]);
        }

        $existing = $matches[0] ?? null;

        if ($existing !== null && $existing['type'] === 'CNAME') {
            throw ValidationException::withMessages([
                'record' => 'A CNAME record already exists for this hostname. Review it in DNS management before creating an A record.',
            ]);
        }

        $input = [
            'type' => 'A',
            'name' => $hostname,
            'content' => $ip,
            'ttl' => $proxied ? 1 : ($existing['ttl'] ?? 1),
            'proxied' => $proxied,
        ];

        if ($existing === null) {
            app(CreateDNSRecord::class)->create($domain, $input);

            return;
        }

        if (empty($existing['id'])) {
            throw ValidationException::withMessages(['record' => 'The DNS provider did not return an ID for the existing record.']);
        }

        $record = $domain->records()->firstOrNew(['provider_record_id' => (string) $existing['id']]);
        app(UpdateDNSRecord::class)->update($record->setRelation('domain', $domain), $input);
    }
}
