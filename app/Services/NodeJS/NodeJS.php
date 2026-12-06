<?php

namespace App\Services\NodeJS;

use App\Services\AbstractService;
use Closure;
use Illuminate\Validation\Rule;

class NodeJS extends AbstractService
{
    public static function id(): string
    {
        return 'nodejs';
    }

    public static function type(): string
    {
        return 'nodejs';
    }

    public function unit(): string
    {
        return '';
    }

    public function creationRules(array $input): array
    {
        return [
            'type' => [
                function (string $attribute, mixed $value, Closure $fail): void {
                    $services = $this->service->server->services()->where('type', self::type());

                    if ($this->service->exists) {
                        $services->whereKeyNot($this->service->id);
                    }

                    if ($services->exists()) {
                        $fail('This server already has a Node.js service record. Remove that record before installing another version.');
                    }
                },
            ],
            'version' => [
                'required',
                Rule::in(config('service.services.nodejs.versions')),
            ],
        ];
    }

    public function deletionRules(): array
    {
        return [
            'service' => [
                function (string $attribute, mixed $value, Closure $fail): void {
                    $inUse = $this->service->server->isolatedUsers()
                        ->where('installed_tooling->node->version', (string) $this->service->version)
                        ->exists();
                    if ($inUse) {
                        $fail('Some sites are using this NodeJS version.');
                    }
                },
            ],
        ];
    }

    
    public function install(bool $replaceSystemNode = false, ?int $upgradeFrom = null): void
    {
        $server = $this->service->server;
        $server->ssh()
            ->setLog($this->service->log)
            ->exec(
                view('ssh.services.nodejs.install-nodejs', [
                    'version' => $this->service->version,
                    'replaceSystemNode' => $replaceSystemNode,
                    'upgradeFrom' => $upgradeFrom,
                ]),
                'install-nodejs-'.$this->service->version
            );
        event('service.installed', $this->service);
        $this->service->server->os()->cleanup();
    }

    
    public function uninstall(): void
    {
        
        
        if ($this->service->server->services()->where('type', 'nodejs')->count() > 1) {
            return;
        }
        $this->service->server->ssh()
            ->setLog($this->service->log)
            ->exec(
                view('ssh.services.nodejs.uninstall-nodejs', [
                    'version' => $this->service->version,
                    'default' => $this->service->is_default,
                ]),
                'uninstall-nodejs-'.$this->service->version
            );
        event('service.uninstalled', $this->service);
        $this->service->server->os()->cleanup();
    }

    public function versionCommand(): ?string
    {
        return '/usr/bin/node -p process.versions.node';
    }
}
