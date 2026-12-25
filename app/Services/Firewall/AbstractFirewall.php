<?php

namespace App\Services\Firewall;

use App\Enums\FirewallRuleStatus;
use App\Services\AbstractService;

abstract class AbstractFirewall extends AbstractService implements Firewall
{
    protected function createBasicFirewallRules(): void
    {
        $ports = ['SSH' => $this->service->server->port ?? 22, 'HTTP' => 80, 'HTTPS' => 443];

        foreach ($ports as $name => $port) {
            $this->service->server->firewallRules()->firstOrCreate(
                ['type' => 'allow', 'protocol' => 'tcp', 'port' => (string) $port, 'source' => null],
                ['name' => $name, 'mask' => null, 'status' => FirewallRuleStatus::READY],
            );
        }
    }
}
