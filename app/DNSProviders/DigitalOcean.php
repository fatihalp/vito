<?php

namespace App\DNSProviders;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DigitalOcean extends AbstractDNSProvider
{
    private const int RECORDS_PER_PAGE = 200;

    public static function id(): string
    {
        return 'digitalocean';
    }

    public function validationRules(array $input): array
    {
        return [
            'domain' => ['required', 'string', 'max:253', 'regex:/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/i'],
            'token' => 'required|string',
        ];
    }

    public function credentialData(array $input): array
    {
        return [
            'domain' => strtolower($input['domain']),
            'token' => $input['token'],
        ];
    }

    public function editValidationRules(array $input): array
    {
        return ['token' => 'nullable|string'];
    }

    public function mergeEditData(array $input): array
    {
        $credentials = $this->dnsProvider->getCredentials();
        $token = $input['token'] ?? null;

        if ($token === null || $token === '' || $token === $credentials['token']) {
            return [$credentials, false];
        }

        return [array_replace($credentials, ['token' => $token]), true];
    }

    public function connect(array $credentials): bool
    {
        $client = $this->client($credentials['token']);
        $domain = $credentials['domain'];
        $path = 'domains/'.rawurlencode($domain);

        try {
            $zone = $client->get($path);
            if ($zone->notFound() || ($zone->ok() && $zone->json('domain.name') !== $domain)) {
                throw ValidationException::withMessages(['domain' => 'This DNS zone was not found in the DigitalOcean team for this token.']);
            }

            $this->checkResponse($zone);
            $this->checkResponse($client->get($path.'/records', ['per_page' => 1]));
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['token' => 'Could not reach the DigitalOcean API.']);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['token' => $e->getMessage()]);
        }

        return true;
    }

    public function getDomains(): array
    {
        $domain = $this->getDomain($this->dnsProvider->getCredentials()['domain']);

        return $domain ? [$domain] : [];
    }

    public function getDomain(string $domainId): array
    {
        $response = $this->http()->get($this->domainPath($domainId));

        if ($response->notFound()) {
            return [];
        }

        if ($this->checkResponse($response)->json('domain.name') !== $domainId) {
            throw new RuntimeException('DigitalOcean returned a different DNS zone.');
        }

        return ['id' => $domainId, 'name' => $domainId];
    }

    public function getRecords(string $domainId, ?string $hostname = null): array
    {
        $path = $this->domainPath($domainId).'/records';
        $client = $this->http();
        $filters = $hostname === null ? [] : ['name' => $hostname];
        $records = [];
        $page = 1;

        do {
            $response = $this->checkResponse($client->get($path, $filters + ['page' => $page, 'per_page' => self::RECORDS_PER_PAGE]));
            $pageRecords = $response->json('domain_records');
            if (! is_array($pageRecords)) {
                throw new RuntimeException('DigitalOcean did not return a DNS record list.');
            }

            foreach ($pageRecords as $record) {
                $records[] = $this->mapRecord($domainId, $record);
            }

            $page++;
        } while ($response->json('links.pages.next'));

        return $records;
    }

    public function createRecord(string $domainId, array $recordData): array
    {
        $path = $this->domainPath($domainId).'/records';
        $payload = $this->recordPayload($domainId, $recordData);
        $response = $this->checkResponse($this->http()->post($path, $payload));

        return $this->mapRecord($domainId, $response->json('domain_record'));
    }

    public function updateRecord(string $domainId, string $recordId, array $recordData): array
    {
        $path = $this->recordPath($domainId, $recordId);
        $payload = $this->recordPayload($domainId, $recordData);
        $response = $this->checkResponse($this->http()->patch($path, $payload));

        return $this->mapRecord($domainId, $response->json('domain_record'));
    }

    public function deleteRecord(string $domainId, string $recordId): bool
    {
        $path = $this->recordPath($domainId, $recordId);

        $this->checkResponse($this->http()->delete($path));

        return true;
    }

    private function http(): PendingRequest
    {
        return $this->client($this->dnsProvider->getCredentials()['token']);
    }

    private function client(#[\SensitiveParameter] string $token): PendingRequest
    {
        return Http::baseUrl('https://api.digitalocean.com/v2')
            ->acceptJson()
            ->withToken($token)
            ->withoutRedirecting();
    }

    private function checkResponse(Response $response): Response
    {
        if (! $response->successful()) {
            $message = match ($response->status()) {
                401, 403 => 'Check that the DigitalOcean token is active and has the required domain permissions.',
                404 => 'DigitalOcean could not find the DNS zone or record.',
                422 => 'DigitalOcean rejected the DNS record. Check its name, value, type, and TTL.',
                default => "The DigitalOcean DNS request failed (HTTP {$response->status()}).",
            };

            throw new RuntimeException($message);
        }

        return $response;
    }

    private function domainPath(string $domainId): string
    {
        if ($domainId !== $this->dnsProvider->getCredentials()['domain']) {
            throw ValidationException::withMessages(['domain' => 'This DNS zone does not belong to the DigitalOcean profile.']);
        }

        return 'domains/'.rawurlencode($domainId);
    }

    private function recordPath(string $domainId, string $recordId): string
    {
        if (! preg_match('/\A[1-9][0-9]*\z/', $recordId)) {
            throw ValidationException::withMessages(['record' => 'The DigitalOcean DNS record ID is invalid.']);
        }

        return $this->domainPath($domainId).'/records/'.$recordId;
    }

    private function mapRecord(string $domain, array $record): array
    {
        $content = match ($record['type']) {
            'CAA' => "{$record['flags']} {$record['tag']} {$record['data']}",
            'SRV' => "{$record['priority']} {$record['weight']} {$record['port']} {$record['data']}",
            default => $record['data'],
        };

        return [
            'id' => (string) $record['id'],
            'type' => $record['type'],
            'name' => $record['name'] === '@' ? $domain : $record['name'].'.'.$domain,
            'content' => $content,
            'ttl' => $record['ttl'],
            'proxied' => false,
            'priority' => $record['type'] === 'MX' ? $record['priority'] : null,
        ];
    }

    private function recordPayload(string $domain, array $record): array
    {
        Validator::make($record, [
            'type' => 'in:A,AAAA,CAA,CNAME,MX,NS,SRV,TXT',
        ], [
            'type.in' => 'DigitalOcean supports A, AAAA, CAA, CNAME, MX, NS, SRV, and TXT record changes here.',
        ])->validate();

        if ($record['proxied'] ?? false) {
            throw ValidationException::withMessages(['proxied' => 'DigitalOcean DNS does not support proxying.']);
        }

        $ttl = (int) ($record['ttl'] ?? 1);
        if ($ttl > 1 && $ttl < 30) {
            throw ValidationException::withMessages(['ttl' => 'DigitalOcean requires a TTL of at least 30 seconds.']);
        }

        $payload = [
            'type' => $record['type'],
            'name' => $this->relativeName($domain, $record['name']),
            'data' => $record['content'],
            'ttl' => $ttl === 1 ? 1800 : $ttl,
        ];

        return match ($record['type']) {
            'CAA' => array_replace($payload, $this->caaData($record['content'])),
            'SRV' => array_replace($payload, $this->srvData($record['content'])),
            'CNAME', 'NS', 'MX' => array_replace($payload, [
                'data' => $this->absoluteTarget($record['content']),
            ], $record['type'] === 'MX' ? ['priority' => (int) ($record['priority'] ?? 10)] : []),
            default => $payload,
        };
    }

    private function relativeName(string $domain, string $name): string
    {
        $name = strtolower($name);
        $hostname = rtrim($name, '.');
        $suffix = '.'.$domain;

        if ($hostname === $domain || $name === '@') {
            return '@';
        }

        if (str_ends_with($hostname, $suffix)) {
            return substr($hostname, 0, -strlen($suffix));
        }

        if (str_ends_with($name, '.')) {
            throw ValidationException::withMessages(['name' => 'The fully qualified record name must be inside this DNS zone.']);
        }

        return $name;
    }

    private function caaData(string $content): array
    {
        if (! preg_match('/\A(\d{1,3})\s+(issue|issuewild|iodef)\s+(.+)\z/', $content, $parts) || (int) $parts[1] > 255) {
            throw ValidationException::withMessages(['content' => 'Enter the CAA flags, tag, and value, for example: 0 issue letsencrypt.org.']);
        }

        return ['flags' => (int) $parts[1], 'tag' => $parts[2], 'data' => $parts[3]];
    }

    private function srvData(string $content): array
    {
        if (! preg_match('/\A(\d{1,5})\s+(\d{1,5})\s+(\d{1,5})\s+(\S+)\z/', $content, $parts)
            || max((int) $parts[1], (int) $parts[2], (int) $parts[3]) > 65535) {
            throw ValidationException::withMessages(['content' => 'Enter the SRV priority, weight, port, and target, for example: 10 5 443 server.example.com.']);
        }

        return ['priority' => (int) $parts[1], 'weight' => (int) $parts[2], 'port' => (int) $parts[3], 'data' => $this->absoluteTarget($parts[4])];
    }

    private function absoluteTarget(string $target): string
    {
        if (str_contains($target, '.') && ! str_ends_with($target, '.')) {
            return $target.'.';
        }

        return $target;
    }
}
