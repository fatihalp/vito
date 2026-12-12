<?php

namespace App\Services\Rust;

use App\Services\AbstractService;
use Closure;

class Rust extends AbstractService
{
    public static function id(): string
    {
        return 'rust';
    }

    public static function type(): string
    {
        return self::id();
    }

    public function unit(): string
    {
        return '';
    }

    public function creationRules(array $input): array
    {
        return [
            'name' => [
                function (string $attribute, mixed $value, Closure $fail): void {
                    $services = $this->service->server->services()->where('type', self::type());

                    if ($this->service->exists) {
                        $services->whereKeyNot($this->service->id);
                    }

                    if ($services->exists()) {
                        $fail('This server already has a Rust installation.');
                    }
                },
            ],
        ];
    }

    public function install(): void
    {
        $this->run(true);
        event('service.installed', $this->service);
    }

    public function uninstall(): void
    {
        $this->run(false);
        event('service.uninstalled', $this->service);
    }

    public function versionCommand(): ?string
    {
        return '/usr/local/bin/rustc --version';
    }

    public function parseVersionOutput(string $output): ?string
    {
        return preg_match('/^rustc (\d+\.\d+\.\d+)\s/m', $output, $matches) ? $matches[1] : null;
    }

    private function run(bool $install): void
    {
        $ssh = $this->service->server->ssh();

        if ($install) {
            $ssh->setLog($this->service->log);
        }

        $ssh->exec(
            view('ssh.services.rust.manage', ['install' => $install, 'serviceId' => $this->service->id]),
            $install ? 'install-rust-stable' : 'uninstall-rust',
        );
    }
}
