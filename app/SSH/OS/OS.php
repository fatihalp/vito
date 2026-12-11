<?php

namespace App\SSH\OS;

use App\Exceptions\SSHCommandError;
use App\Models\Server;
use App\Models\ServerLog;
use App\Models\Site;
use Illuminate\Support\Str;
use RuntimeException;

class OS
{
    public const FILE_NOT_FOUND = 'VITO_NO_FILE';

    public const READ_LIMIT = 1048576;

    public const KEY_READ_LIMIT = 16384;

    public const SCAN_LIMIT = 16777216;

    private const SHELL_IDENTIFIER = '/\A[A-Za-z_][A-Za-z0-9_]*\z/';

    public function __construct(protected Server $server) {}

    private function assertShellIdentifier(string $name): void
    {
        if (preg_match(self::SHELL_IDENTIFIER, $name) !== 1) {
            throw new RuntimeException('Refusing to emit shell statement with unsafe identifier.');
        }
    }

    
    public function waitForBoot(int $timeout = 300): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.wait-for-boot', [
                'timeout' => $timeout,
            ]),
            'wait-for-boot'
        );
    }

    
    public function installDependencies(): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.install-dependencies', [
                'name' => $this->server->creator->name,
                'email' => $this->server->creator->email,
            ]),
            'install-dependencies'
        );
    }

    
    public function upgrade(?ServerLog $serverLog = null): array
    {
        $ssh = $this->server->ssh();
        if ($serverLog instanceof ServerLog) {
            $ssh->setLog($serverLog);
        }

        $result = $ssh->exec(
            view('ssh.os.upgrade'),
            'upgrade'
        );

        return [
            'upgraded' => max(str($result)->after('Packages upgraded:')->trim()->toInteger(), 0),
            'reboot_required' => str($result)->after('Reboot required:')->trim()->toInteger() === 1,
        ];
    }

    
    public function upgradeKernel(?ServerLog $serverLog = null): void
    {
        $ssh = $this->server->ssh();
        if ($serverLog instanceof ServerLog) {
            $ssh->setLog($serverLog);
        }

        $ssh->exec(
            view('ssh.os.upgrade-kernel'),
            'upgrade-kernel'
        );
    }

    
    public function availableUpdates(): array
    {
        $result = $this->server->ssh()->exec(
            view('ssh.os.available-updates'),
            'check-available-updates'
        );

        return [
            'updates' => max(str($result)->after('Available updates:')->trim()->toInteger(), 0),
            'kernel' => max(str($result)->after('Kernel updates:')->trim()->toInteger(), 0),
        ];
    }

    
    public function createUser(string $user, string $password, string $key, bool $clearKeys = false): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.create-user', [
                'user' => $user,
                'password' => $password,
                'key' => $key,
                'clearKeys' => $clearKeys,
            ]),
            'create-user'
        );
    }

    
    public function createIsolatedUser(string $user, string $password, int $site_id): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.create-isolated-user', [
                'user' => $user,
                'serverUser' => $this->server->getSshUser(),
                'password' => $password,
                'key' => escapeshellarg(trim($this->server->sshKey()['public_key'])),
            ]),
            'create-isolated-user',
            $site_id
        );
    }

    
    public function deleteIsolatedUser(string $user): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.delete-isolated-user', [
                'user' => $user,
                'serverUser' => $this->server->getSshUser(),
            ]),
            'delete-isolated-user'
        );
    }

    
    public function getPublicKey(string $user): string
    {
        $key = $this->server->ssh()->exec(
            view('ssh.os.read-file', [
                'path' => '/home/'.$user.'/.ssh/id_rsa.pub',
                'limit' => self::KEY_READ_LIMIT,
            ]),
            'get-public-key'
        );

        if (trim($key) === '') {
            throw new SSHCommandError(message: 'Failed to read the public key for '.$user);
        }

        return $this->publicKey($key);
    }

    
    public function deploySSHKey(string $key, string $user): void
    {
        $this->server->ssh($user)->exec(
            view('ssh.os.deploy-ssh-key', [
                'key' => $key,
            ]),
            'deploy-ssh-key'
        );
    }

    
    public function deleteSSHKey(string $key, string $user): void
    {
        $this->server->ssh($user)->exec(
            view('ssh.os.delete-ssh-key', [
                'key' => $key,
            ]),
            'delete-ssh-key'
        );
    }

    
    public function generateSSHKey(string $name, ?Site $site = null): void
    {
        $this->server->ssh($site?->user)->exec(
            view('ssh.os.generate-ssh-key', [
                'name' => $name,
            ]),
            'generate-ssh-key',
            $site?->id
        );
    }

    public function deleteSSHKeyPair(string $name, Site $site): void
    {
        $this->assertShellIdentifier($name);
        if ($name !== $site->getSshKeyName() && ! preg_match('/\Asite_'.$site->id.'_[a-z0-9]{16}\z/', $name)) {
            throw new RuntimeException('The SSH key does not belong to this site');
        }

        $this->server->ssh($site->user)->exec(
            view('ssh.os.delete-ssh-key-pair', ['name' => escapeshellarg($name)]),
            'delete-ssh-key-pair',
            $site->id,
        );
    }

    
    public function readSSHKey(string $name, ?Site $site = null): string
    {
        return $this->publicKey($this->server->ssh($site?->user)->exec(
            view('ssh.os.read-ssh-key', [
                'name' => $name,
                'limit' => self::KEY_READ_LIMIT,
            ]),
            'read-ssh-key'
        ));
    }

    private function publicKey(string $output): string
    {
        if (strlen($output) > self::KEY_READ_LIMIT || str_contains(trim($output), "\n")) {
            throw new SSHCommandError(message: 'The SSH public key is invalid or too large');
        }

        return $output;
    }

    
    public function reboot(): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.reboot'),
            'reboot'
        );
    }

    
    public function readFile(string $path, int $timeout = 0, ?string $within = null, ?string $user = null): string
    {
        $content = $this->server->ssh($user)->exec(
            command: view('ssh.os.read-file', [
                'path' => $path,
                'within' => $within,
                'limit' => self::READ_LIMIT,
            ]),
            timeout: $timeout,
        );

        if (strlen($content) > self::READ_LIMIT) {
            throw new SSHCommandError(message: 'The file is larger than '.self::READ_LIMIT.' bytes');
        }

        return trim($content);
    }

    
    public function tail(string $path, int $lines): string
    {
        return $this->server->ssh()->exec(
            view('ssh.os.tail', [
                'path' => $path,
                'lines' => $lines,
                'bytes' => self::READ_LIMIT,
            ])
        );
    }

    
    public function runScript(
        string $path,
        string $script,
        ?ServerLog $serverLog,
        ?string $user = null,
        ?array $variables = [],
        ?array $aliases = [],
        ?string $stepGroup = null,
        ?string $pidFile = null,
    ): ServerLog {
        $ssh = $this->server->ssh($user);
        if ($serverLog instanceof ServerLog) {
            $ssh->setLog($serverLog);
        }
        $doneMarker = Str::random(16);
        $command = "set -e\n";
        $command .= "set -o pipefail\n";
        $command .= "shopt -s expand_aliases\n";
        if ($aliases !== null && $aliases !== []) {
            foreach ($aliases as $key => $alias) {
                $this->assertShellIdentifier((string) $key);
                $command .= sprintf("alias %s=%s\n", $key, escapeshellarg((string) $alias));
            }
        }
        if ($variables !== null && $variables !== []) {
            foreach ($variables as $key => $variable) {
                $this->assertShellIdentifier((string) $key);
                $command .= sprintf("export %s=%s\n", $key, escapeshellarg((string) $variable));
            }
        }
        $command .= view('ssh.os.run-script', [
            'path' => $path,
            'script' => $script,
            'stepGroup' => $stepGroup,
            'pidFile' => $pidFile,
            'doneMarker' => $doneMarker,
        ]);

        $ssh->exec($command, 'run-script', doneMarker: $doneMarker);

        
        $log = $ssh->log;

        return $log;
    }

    
    public function cleanup(): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.cleanup'),
            'cleanup'
        );
    }

    
    public function resourceInfo(): array
    {
        $info = $this->server->ssh()->exec(
            command: view('ssh.os.resource-info'),
            timeout: 5,
        );

        $values = [];
        foreach (preg_split('/\R/', $info) ?: [] as $line) {
            if (preg_match('/^([a-z_]+):(.*)$/', trim($line), $matches) === 1) {
                $values[$matches[1]] = trim($matches[2]);
            }
        }

        $nullIfEmpty = fn (string $key): ?string => ($values[$key] ?? '') === '' ? null : $values[$key];

        [$cpuUsage, $cpuSteal] = array_pad(explode('|', $values['cpu_usage_and_steal'] ?? ''), 2, '');

        return [
            'load' => $values['load'] ?? '',
            'memory_total' => $values['memory_total'] ?? '',
            'memory_used' => $values['memory_used'] ?? '',
            'memory_free' => $values['memory_free'] ?? '',
            'disk_total' => $values['disk_total'] ?? '',
            'disk_used' => $values['disk_used'] ?? '',
            'disk_free' => $values['disk_free'] ?? '',
            'cpu_cores' => $nullIfEmpty('cpu_cores'),
            'cpu_physical_cores' => $nullIfEmpty('cpu_physical_cores'),
            'cpu_usage_percent' => $cpuUsage === '' ? null : $cpuUsage,
            'cpu_per_core_usage_percent' => null,
            'cpu_steal_percent' => $cpuSteal === '' ? null : $cpuSteal,
            'swap_total' => $nullIfEmpty('swap_total'),
            'swap_used' => $nullIfEmpty('swap_used'),
            'swap_free' => $nullIfEmpty('swap_free'),
            'swap_used_percent' => $nullIfEmpty('swap_used_percent'),
            'oom_kill_count' => $nullIfEmpty('oom_kill_count'),
            'uptime_seconds' => $nullIfEmpty('uptime_seconds'),
            'reboot_required' => ($values['reboot_required'] ?? '0') === '1',
        ];
    }

    
    public function deleteFile(string $path, ?string $user = null): void
    {
        $this->server->ssh($user)->exec(
            view('ssh.os.delete-file', [
                'path' => $path,
            ]),
            'delete-file'
        );
    }

    
    public function write(string $path, string $content, ?string $user = null, ?string $within = null): void
    {
        $this->server->ssh()->write(
            $path,
            $content,
            $user,
            'write-file',
            within: $within,
        );
    }

    
    public function clearFile(string $path): void
    {
        $this->server->ssh()->exec(
            view('ssh.os.clear-file', [
                'path' => $path,
            ]),
            'clear-file'
        );
    }
}
