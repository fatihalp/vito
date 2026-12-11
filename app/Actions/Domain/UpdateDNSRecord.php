<?php

namespace App\Actions\Domain;

use App\Models\DNSRecord;
use Exception;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateDNSRecord
{
    
    public function update(DNSRecord $dnsRecord, array $input): DNSRecord
    {
        $this->validate($input);

        $provider = $dnsRecord->domain->dnsProvider->provider();

        try {
            $recordData = $provider->updateRecord(
                $dnsRecord->domain->provider_domain_id,
                $dnsRecord->provider_record_id,
                $input
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            throw ValidationException::withMessages([
                'record' => [$e->getMessage()],
            ]);
        }

        $dnsRecord->type = $recordData['type'] ?? $input['type'];
        $dnsRecord->name = $recordData['name'] ?? $input['name'];
        $dnsRecord->content = $recordData['content'] ?? $input['content'];
        $dnsRecord->ttl = $recordData['ttl'] ?? $input['ttl'] ?? 1;
        $dnsRecord->proxied = $recordData['proxied'] ?? $input['proxied'] ?? false;
        $dnsRecord->priority = $recordData['priority'] ?? $input['priority'] ?? null;
        $dnsRecord->metadata = $recordData;
        $dnsRecord->save();

        return $dnsRecord;
    }

    private function validate(array $input): void
    {
        Validator::make($input, DNSRecordRules::rules())->validate();
    }
}
