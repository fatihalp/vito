<?php

namespace App\Services\Database;

use App\Actions\PostgresCluster\SyncPostgresListenAddresses;
use App\DTOs\ServiceLog;
use App\Enums\DatabaseUserPermission;
use App\Exceptions\SSHCommandError;
use App\Models\BackupFile;
use App\Models\DatabaseUser;
use App\Models\Server;
use App\Services\HasLogs;
use App\Services\SupportsNetworking;
use Illuminate\Contracts\View\View;

class Postgresql extends AbstractDatabase implements HasLogs, SupportsNetworking
{
    use ManagesDatabaseNetworking;

    private const TRANSIENT_TABLES = [
        'agent_push_subscriptions',
        'cache',
        'cache_locks',
        'failed_jobs',
        'job_batches',
        'jobs',
        'password_reset_tokens',
        'password_resets',
        'passkeys',
        'personal_access_tokens',
        'sessions',
    ];

    protected array $systemDbs = ['template0', 'template1', 'postgres'];

    
    protected array $systemUsers = ['postgres'];

    protected string $defaultCharset = 'UTF8';

    protected int $headerLines = 2;

    protected string $separator = '|';

    protected bool $removeLastRow = true;

    public function getDatabaseSizes(): array
    {
        $output = $this->service->server->ssh()->exec(
            view($this->getScriptView('get-database-sizes'), [
                'databases' => $this->service->server->databases()->pluck('name')->all(),
            ]),
            'get-database-sizes',
            timeout: 20,
        );

        $sizes = [];

        foreach (array_filter(explode("\n", trim($output))) as $line) {
            $sizes = array_replace($sizes, json_decode($line, true, flags: JSON_THROW_ON_ERROR));
        }

        return $sizes;
    }

    public function databaseUserExists(Server $server, string $username, string $host, ?DatabaseUser $ignore = null): bool
    {
        return $server->databaseUsers()
            ->where('username', $username)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->exists();
    }

    public static function id(): string
    {
        return 'postgresql';
    }

    public static function type(): string
    {
        return 'database';
    }

    public function unit(): string
    {
        return 'postgresql';
    }

    protected function installScript(): View
    {
        return view($this->getScriptView('install'), [
            'version' => $this->service->version,
        ]);
    }

    public function versionCommand(): ?string
    {
        return 'psql --version | grep -oE \'[0-9]+\.[0-9]+(\.[0-9]+)?\' | head -n 1';
    }

    public function networkingPort(): int
    {
        return 5432;
    }

    
    protected function writeNetworkingConfig(bool $enable): void
    {
        $this->service->server->ssh()->exec(
            view($this->getNetworkingScriptView('write-networking'), [
                ...$this->networkingScriptData(),
                'address' => $this->listenAddresses($enable),
                'open' => $enable,
            ]),
            ($enable ? 'enable' : 'disable').'-postgresql-networking'
        );
    }

    
    protected function runNetworkingRollback(): void
    {
        $this->service->server->ssh()->exec(
            view($this->getNetworkingScriptView('rollback-networking'), $this->networkingScriptData()),
            'rollback-postgresql-networking'
        );
    }

    
    protected function verifyNetworking(bool $expectedOpen): void
    {
        $expected = $this->listenAddresses($expectedOpen);

        if (! $this->networkingValueMatches($this->networkingListenAddresses(), $expected)) {
            throw new SSHCommandError("{$this->service->name} is not listening on {$expected} after the restart.");
        }
    }

    public function networkingProbeCommand(): string
    {
        return 'timeout 10 sudo -u postgres psql -tAc "SHOW listen_addresses"';
    }

    public function parseNetworkingProbe(string $output): ?bool
    {
        if (trim($output) === '') {
            return null;
        }

        return collect(explode(',', $output))
            ->map(fn (string $value): string => trim($value))
            ->intersect(['0.0.0.0', '*', '::'])
            ->isNotEmpty();
    }

    public function listenAddresses(bool $open): string
    {
        return implode(',', array_filter([
            $open ? '0.0.0.0' : 'localhost',
            ...SyncPostgresListenAddresses::privateAddresses($this->service->server),
        ]));
    }

    
    private function networkingListenAddresses(): string
    {
        return $this->service->server->ssh()->clearLog()->exec($this->networkingProbeCommand());
    }

    
    private function networkingScriptData(): array
    {
        $directory = sprintf('/etc/postgresql/%s/main', $this->service->version);

        return [
            'conf' => $directory.'/postgresql.conf',
            'hba' => $directory.'/pg_hba.conf',
            'directory' => $directory.'/conf.d',
            'dropIn' => $directory.'/conf.d/zz-vito-networking.conf',
        ];
    }

    
    public function link(string $username, string $host, array $databases, string $permission = 'admin'): void
    {
        foreach ($databases as $database) {
            $this->reconcilePrivileges($database);
        }
    }

    
    public function unlink(string $username, string $host): void
    {
        foreach ($this->userDatabases($username, $host) as $database) {
            $this->reconcilePrivileges($database, [$username]);
        }
    }

    
    public function deleteUser(string $username, string $host): void
    {
        foreach ($this->userDatabases($username, $host) as $database) {
            $this->reconcilePrivileges($database, [$username]);
        }

        parent::deleteUser($username, $host);
    }

    public function restoreBackup(BackupFile $backupFile, string $database): void
    {
        parent::restoreBackup($backupFile, $database);

        $this->reconcilePrivileges($database);
    }

    public function logs(): array
    {
        return [
            new ServiceLog(
                key: 'postgresql:journal',
                serviceLabel: 'PostgreSQL',
                label: 'Service journal',
                source: ServiceLog::SOURCE_JOURNAL,
                target: 'postgresql@'.$this->service->version.'-main.service',
            ),
            new ServiceLog(
                key: 'postgresql:server',
                serviceLabel: 'PostgreSQL',
                label: 'Database log',
                source: ServiceLog::SOURCE_FILE,
                target: '/var/log/postgresql/postgresql-'.$this->service->version.'-main.log',
            ),
        ];
    }

    
    private function reconcilePrivileges(string $database, array $revokeOnly = []): void
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $database) !== 1) {
            return;
        }

        $revokeOnly = array_values(array_filter(
            $revokeOnly,
            fn (string $username): bool => preg_match('/^[A-Za-z0-9_-]+$/', $username) === 1
        ));

        $roster = $this->service->server->databaseUsers()
            ->get()
            ->filter(fn (DatabaseUser $user): bool => in_array($database, (array) $user->databases, true))
            ->filter(fn (DatabaseUser $user): bool => ! in_array($user->username, $revokeOnly, true))
            ->filter(fn (DatabaseUser $user): bool => preg_match('/^[A-Za-z0-9_-]+$/', $user->username) === 1)
            ->map(fn (DatabaseUser $user): array => [
                'username' => $user->username,
                'permission' => $user->permission->value,
            ])
            ->values()
            ->all();

        if ($roster === [] && $revokeOnly === []) {
            return;
        }

        $usernames = array_column($roster, 'username');

        $grantCreators = array_values(array_unique(array_merge(
            ['postgres'],
            array_column(
                array_filter($roster, fn (array $user): bool => $user['permission'] !== DatabaseUserPermission::READ->value),
                'username'
            )
        )));

        $scrubUsers = array_values(array_unique(array_merge($usernames, $revokeOnly)));

        $revokeCreators = array_values(array_unique(array_merge(['postgres'], $usernames, $revokeOnly)));

        $this->service->server->ssh()->exec(
            view($this->getScriptView('reconcile'), [
                'database' => $database,
                'version' => $this->service->version,
                'users' => $roster,
                'grantCreators' => $grantCreators,
                'revokeCreators' => $revokeCreators,
                'scrubUsers' => $scrubUsers,
                'protectedUsers' => array_column(
                    array_filter($roster, fn (array $user): bool => $user['permission'] === DatabaseUserPermission::PROTECTED->value),
                    'username'
                ),
                'transientTables' => self::TRANSIENT_TABLES,
            ]),
            'sync-database-privileges'
        );
    }

    
    private function userDatabases(string $username, string $host): array
    {
        $user = $this->service->server->databaseUsers()
            ->where('username', $username)
            ->where('host', $host)
            ->first();

        return $user === null ? [] : (array) $user->databases;
    }
}
