<?php

namespace App\Actions\Domain;

use App\Models\DNSRecord;
use App\Models\Domain;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateDNSRecord
{
    
    public function create(Domain $domain, array $input): DNSRecord
    {
        $this->validate($input);

        $provider = $domain->dnsProvider->provider();

        try {
            $recordData = $provider->createRecord($domain->provider_domain_id, $input);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'record' => [$e->getMessage()],
            ]);
        }

        $dnsRecord = new DNSRecord;
        $dnsRecord->domain_id = $domain->id;
        $dnsRecord->type = $recordData['type'] ?? $input['type'];
        $dnsRecord->name = $recordData['name'] ?? $input['name'];
        $dnsRecord->content = $recordData['content'] ?? $input['content'];
        $dnsRecord->ttl = $recordData['ttl'] ?? $input['ttl'] ?? 1;
        $dnsRecord->proxied = $recordData['proxied'] ?? $input['proxied'] ?? false;
        $dnsRecord->priority = $recordData['priority'] ?? $input['priority'] ?? null;
        $dnsRecord->provider_record_id = $recordData['id'];
        $dnsRecord->metadata = $recordData;
        $dnsRecord->save();

        return $dnsRecord;
    }

    private function validate(array $input): void
    {
        Validator::make($input, DNSRecordRules::rules())->validate();
    }
}
