<?php

namespace App\Helpers;

use App\Exceptions\SSHAuthenticationError;
use App\Exceptions\SSHCommandError;
use App\Exceptions\SSHConnectionError;
use App\Models\Server;
use App\Models\ServerLog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Net\SFTP;
use phpseclib3\Net\SSH2;
use RuntimeException;
use Throwable;

class SSH
{
    public const MAX_OUTPUT_BYTES = 33554432;

    public Server $server;

    public ?ServerLog $log = null;

    protected SSH2|SFTP|null $connection = null;

    protected string $user = '';

    protected ?string $asUser = null;

    protected array $variables = [];

    protected string $privateKeyPath;

    public function init(Server $server, ?string $asUser = null): self
    {
        $this->connection = null;
        $this->log = null;
        $this->asUser = null;
        $this->variables = [];
        $this->server = $server->refresh();
        $this->user = $server->getSshUser();
        if ($asUser && $asUser !== $server->getSshUser()) {
            $this->asUser = $asUser;
        }
        $this->privateKeyPath = $this->server->sshKey()['private_key_path'];

        return $this;
    }

    public function usingKey(string $privateKeyPath): self
    {
        $this->privateKeyPath = $privateKeyPath;

        return $this;
    }

    private function ensureLog(?string $log, ?int $siteId = null): void
    {
        if (! $this->log instanceof ServerLog && $log) {
            $this->log = ServerLog::newLog($this->server, $log);
            if ($siteId !== null && $siteId !== 0) {
                $this->log->forSite($siteId);
            }
            $this->log->save();
        }
    }

    private function ensureSftp(): SFTP
    {
        if (! $this->connection instanceof SFTP) {
            $this->connect(true);
        }

        if (! $this->connection instanceof SFTP) {
            throw new RuntimeException('Connection is not established!');
        }

        return $this->connection;
    }

    protected function writeOutput(string $chunk): void
    {
        $this->log?->write($chunk);
    }

    private function abortWhenOutputExceeds(int $size, int $limit): void
    {
        if ($size > ($limit > 0 ? $limit : static::MAX_OUTPUT_BYTES)) {
            $this->disconnect();
            throw new RuntimeException('Remote output exceeded its size limit');
        }
    }

    public function setLog(?ServerLog $log): self
    {
        $this->log = $log;

        return $this;
    }

    public function clearLog(): self
    {
        $this->log = null;

        return $this;
    }

    public function asUser(?string $user): self
    {
        $this->asUser = $user;

        return $this;
    }

    public function variables(array $variables): self
    {
        $this->variables = $variables;

        return $this;
    }

    public function connect(bool $sftp = false): void
    {
        $ip = $this->server->is_self ? '127.0.0.1' : $this->server->ip;
        if (str($ip)->contains(':')) {
            $ip = '['.$ip.']';
        }
        try {
            if ($sftp) {
                $this->connection = new SFTP($ip, $this->server->port);
            } else {
                $this->connection = new SSH2($ip, $this->server->port);
            }

            $login = $this->connection->login(
                $this->user,
                PublicKeyLoader::loadPrivateKey((string) file_get_contents($this->privateKeyPath))
            );

            if (! $login) {
                throw new SSHAuthenticationError('Error authenticating');
            }
        } catch (Throwable $e) {
            Log::error('Error connecting', [
                'msg' => $e->getMessage(),
            ]);
            throw new SSHConnectionError($e->getMessage());
        }
    }

    public function exec(
        string|View $command,
        string $log = '',
        ?int $siteId = null,
        ?bool $stream = false,
        ?callable $streamCallback = null,
        int $timeout = 0,
        int $outputLimit = 0,
        ?string $doneMarker = null,
    ): string
    {
        $this->ensureLog($log, $siteId);

        try {
            if (! $this->connection instanceof SSH2) {
                $this->connect();
            }
        } catch (Throwable $e) {
            $this->writeOutput($e->getMessage());
            throw new SSHConnectionError($e->getMessage());
        }

        try {
            $envPrefix = '';
            foreach ($this->variables as $key => $value) {
                $envPrefix .= sprintf('export %s=%s; ', $key, escapeshellarg($value));
            }
            $command = $envPrefix.'set -e; '.$command;
            if ($this->asUser !== null && $this->asUser !== '' && $this->asUser !== '0') {
                $delimiter = 'VITO_'.Str::random(16);
                $command = <<<BASH
                sudo -u {$this->asUser} bash <<'{$delimiter}'
                cd ~ || { echo 'VITO_SSH_ERROR: failed to cd to home directory' >&2; exit 1; }
                {$command}
                {$delimiter}
                BASH;
            }

            $this->connection->setTimeout($timeout);
            if ($stream === true) {
                $received = 0;
                $this->connection->exec($command, function ($output) use ($streamCallback, $outputLimit, &$received) {
                    $received += strlen($output);
                    $this->abortWhenOutputExceeds($received, $outputLimit);
                    $this->writeOutput($output);

                    return $streamCallback($output);
                });

                return '';
            }
            $output = '';
            $markedExitStatus = null;
            $this->connection->exec($command, function (string $out) use (&$output, &$markedExitStatus, $outputLimit, $doneMarker): bool {
                $this->abortWhenOutputExceeds(strlen($output) + strlen($out), $outputLimit);
                $this->writeOutput($out);

                $output .= $out;
                $markedExitStatus = $doneMarker === null ? null : $this->exitStatusFromDoneMarker($output, $doneMarker);

                return $markedExitStatus !== null;
            });
            $exitStatus = $markedExitStatus ?? $this->connection->getExitStatus();
            if ($exitStatus !== 0 || Str::contains($output, 'VITO_SSH_ERROR')) {
                throw new SSHCommandError(
                    message: 'SSH command failed with an error',
                    log: $this->log
                );
            }

            return $output;
        } catch (Throwable $e) {
            Log::error('Error executing command', [
                'msg' => $e->getMessage(),
                'log' => $this->log,
            ]);
            $this->writeOutput($e->getMessage());
            throw new SSHCommandError(
                message: $e->getMessage(),
                log: $this->log
            );
        }
    }

    private function exitStatusFromDoneMarker(string $output, string $doneMarker): ?int
    {
        if (preg_match('/::vito-done::'.preg_quote($doneMarker, '/').'::(\d+)/', substr($output, -512), $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    public function upload(string $local, string $remote, ?string $owner = null, ?string $log = null, ?int $siteId = null, string $permission = '644'): void
    {
        $this->ensureLog($log, $siteId);
        $sftp = $this->ensureSftp();

        $tmpName = Str::random(10).strtotime('now');
        $tempPath = home_path($this->user).'/'.$tmpName;

        $sftp->put($tempPath, $local, SFTP::SOURCE_LOCAL_FILE);

        if ($owner === null || $owner === '' || $owner === '0') {
            $owner = $this->user;
        }

        $this->exec(sprintf(
            'sudo mv %s %s && sudo chown %s:%s %s && sudo chmod %s %s',
            $tempPath,
            $remote,
            $owner,
            $owner,
            $remote,
            $permission,
            $remote
        ));
    }

    public function download(string $local, string $remote, ?string $log = null, ?int $siteId = null): void
    {
        $this->ensureLog($log, $siteId);
        $sftp = $this->ensureSftp();

        $sftp->get($remote, $local);
    }

    public function write(string $remotePath, string|View $content, ?string $owner = null, ?string $log = null, ?int $siteId = null, ?string $within = null): void
    {
        $tmpName = Str::random(10).strtotime('now');

        try {
            $storageDisk = Storage::disk('local');
            $storageDisk->put($tmpName, $content);
            $tmpRemotePath = '/tmp/'.$tmpName;
            $this->upload($storageDisk->path($tmpName), $tmpRemotePath, $owner, $log, $siteId, '600');
            $this->asUser($owner)->exec(
                view('ssh.os.write-file', [
                    'tmpPath' => $tmpRemotePath,
                    'path' => $remotePath,
                    'within' => $within,
                    'size' => $storageDisk->size($tmpName),
                ])
            );
        } catch (Throwable $e) {
            throw new SSHCommandError(
                message: $e->getMessage()
            );
        } finally {
            if (Storage::disk('local')->exists($tmpName)) {
                Storage::disk('local')->delete($tmpName);
            }
        }
    }

    public function disconnect(): void
    {
        if ($this->connection instanceof SSH2) {
            $this->connection->disconnect();
            $this->connection = null;
        }
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}
