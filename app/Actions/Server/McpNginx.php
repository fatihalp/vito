<?php

namespace App\Actions\Server;

use App\Actions\Webserver\ValidateNginxVhostChange;
use App\Models\Server;
use App\Models\Site;
use App\Services\Webserver\Nginx;
use App\SSH\OS\OS;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class McpNginx
{
    public const array LOG_TYPES = ['access', 'error'];

    public function __construct(private ValidateNginxVhostChange $vhostValidator) {}

    public function service(Server $server): Nginx
    {
        $nginx = $server->webserver()?->handler();

        if (! $nginx instanceof Nginx) {
            throw ValidationException::withMessages(['server' => 'This server does not use Nginx.']);
        }

        return $nginx;
    }

    public function status(Server $server, Nginx $nginx): array
    {
        return [
            'state' => $server->systemd()->activeStates([$nginx->unit()])[0] ?? 'unknown',
            'version' => $nginx->version(),
        ];
    }

    public function test(Nginx $nginx): array
    {
        $result = $nginx->testConfig();

        return ['valid' => $result['status'] === Nginx::CONFIG_ACCEPTED, 'output' => $result['output']];
    }

    public function reload(Server $server, Nginx $nginx): array
    {
        $this->ensureAccepted($this->exclusively($server, $nginx->reloadTestedConfig(...)), 'server');

        return ['reloaded' => true];
    }

    public function readVhost(Site $site, Nginx $nginx): array
    {
        $vhost = $nginx->getVHost($site);

        return [
            'site_id' => $site->id,
            'revision' => $this->revision($vhost),
            'vhost' => mb_scrub($vhost, 'UTF-8'),
            'regenerated_by_panel' => $site->vhost_generation_enabled,
        ];
    }

    public function updateVhost(Site $site, Nginx $nginx, string $vhost, string $revision): array
    {
        if ($site->isSuspended()) {
            throw ValidationException::withMessages(['site_id' => 'The site is suspended. Resume it in the panel before changing its vhost.']);
        }

        $vhost = rtrim($vhost)."\n";

        $result = $this->exclusively($site->server, function () use ($site, $nginx, $vhost, $revision): array {
            $current = $nginx->getVHost($site);

            if (! hash_equals($this->revision($current), $revision)) {
                return ['status' => Nginx::VHOST_CHANGED, 'output' => ''];
            }

            $this->vhostValidator->validate($current, $vhost);

            return $nginx->replaceVHost($site, $vhost, $revision);
        });

        $this->ensureAccepted($result, 'vhost');

        return [
            'site_id' => $site->id,
            'updated' => true,
            'revision' => $this->revision($vhost),
            'regenerated_by_panel' => $site->vhost_generation_enabled,
        ];
    }

    public function logs(Site $site, string $type, int $lines): array
    {
        $content = $site->server->os()->tail(Nginx::siteLogPath($site, $type), $lines);

        return [
            'site_id' => $site->id,
            'type' => $type,
            'logs' => trim($content) === OS::FILE_NOT_FOUND ? null : mb_scrub($content, 'UTF-8'),
        ];
    }

    private function revision(string $vhost): string
    {
        return hash('sha256', $vhost);
    }

    private function exclusively(Server $server, Closure $operation): array
    {
        return Cache::lock("mcp:nginx:{$server->id}", 300)->get($operation)
            ?: throw ValidationException::withMessages(['server' => 'An Nginx change is already running on this server.']);
    }

    private function ensureAccepted(array $result, string $field): void
    {
        $error = match ($result['status']) {
            Nginx::CONFIG_ACCEPTED => null,
            Nginx::VHOST_CHANGED => 'The vhost changed. Read it again before saving.',
            Nginx::CONFIG_INVALID => 'Nginx rejected the configuration, so nothing was reloaded and any vhost change was reverted: '.$result['output'],
            default => 'Nginx could not be reloaded, and any vhost change was reverted: '.$result['output'],
        };

        if ($error !== null) {
            throw ValidationException::withMessages([$field => $error]);
        }
    }
}
