<?php

namespace App\Actions\Webserver;

use App\Enums\HostedDomainStatus;
use App\Enums\HostedDomainType;
use App\Models\HostedDomain;
use App\Models\Redirect;
use App\Models\Site;
use App\Models\Ssl;
use Illuminate\Support\Collection;
use Mustache\Engine;
use RuntimeException;

class GenerateNginxConfig
{
    private const string PHP_VALUE_TOKEN = '@@VITO_PHP_VALUE@@';

    private const array SERVED_STATUSES = [HostedDomainStatus::ACTIVE, HostedDomainStatus::UPDATING];

    private const array UNVERIFIED_STATUSES = [HostedDomainStatus::CREATING, HostedDomainStatus::PENDING];

    public function generate(Site $site, ?string $template = null): string
    {
        $site->load(['hostedDomains.ssl', 'activeRedirects']);

        $engine = new Engine([
            'escape' => fn ($value) => $value,
            'partials' => [
                'listen' => $this->template('listen'),
                'verification' => $this->template('verification'),
            ],
        ]);
        $data = $this->data($site);
        $config = format_webserver_config($engine->render($template ?? $this->siteTemplate($site), $data));

        return str_replace(self::PHP_VALUE_TOKEN, $data['php_value'], $config);
    }

    public function defaultTemplate(): string
    {
        return $this->template('vhost');
    }

    private function siteTemplate(Site $site): string
    {
        return $site->isSuspended()
            ? $this->template('suspended-vhost')
            : ($site->vhost_template ?: $this->defaultTemplate());
    }

    private function template(string $name): string
    {
        return file_get_contents(resource_path("views/ssh/services/webserver/nginx/{$name}.mustache"));
    }

    private function data(Site $site): array
    {
        $typeData = $site->type()->vhostData();
        $isPhp = $typeData['is_php'] ?? false;
        $appliesPhpSettings = $isPhp && $site->vhost_template === null;
        $phpSettings = $appliesPhpSettings ? $site->phpSettings() : [];
        $basicAuthUsers = data_get($site->type_data, 'basic_auth.enabled') ? data_get($site->type_data, 'basic_auth.users', []) : [];

        [$primary, $others] = $site->hostedDomains->partition(fn (HostedDomain $domain): bool => $domain->type === HostedDomainType::PRIMARY);
        [$redirects, $aliases] = $others->whereIn('status', self::SERVED_STATUSES)
            ->partition(fn (HostedDomain $domain): bool => $domain->type === HostedDomainType::REDIRECT);
        $unverified = $others->whereIn('status', self::UNVERIFIED_STATUSES);

        $serverBlocks = $this->serverBlocks($site, $primary->take(1)->concat($aliases));
        $forceSslDomains = $site->force_ssl ? $serverBlocks->where('listen_443', true)->pluck('domains')->collapse()->all() : [];

        return [
            'is_php' => $isPhp,
            'is_static' => $typeData['is_static'] ?? false,
            'is_reverse_proxy' => $typeData['is_reverse_proxy'] ?? false,
            'primary_domain' => $site->domain,
            'root' => $site->getWebDirectoryPath(),
            'port' => $site->port,
            'type_data' => $site->type_data ?? [],
            'verification_key' => $site->verification_key,
            'php_socket' => $isPhp ? $this->phpSocket($site) : '',
            'php_value' => $appliesPhpSettings ? $this->phpValue($site) : '',
            'client_max_body_size' => isset($phpSettings['max_upload_size']) ? $phpSettings['max_upload_size'].'M' : false,
            'fastcgi_read_timeout' => isset($phpSettings['max_execution_time']) ? $phpSettings['max_execution_time'].'s' : false,
            'basic_auth_enabled' => ! empty($basicAuthUsers),
            'basic_auth_realm' => $site->domain,
            'basic_auth_file' => $site->htpasswdPath(),
            'basic_auth_users' => array_values($basicAuthUsers),
            'redirects' => $site->activeRedirects->map($this->redirect(...))->all(),
            'server_blocks' => $serverBlocks->all(),
            'redirect_blocks' => $redirects->map(fn (HostedDomain $domain): array => [
                ...$this->listen($domain->ssl, listensOnHttp: true),
                'domains' => [['name' => $domain->domain]],
                'redirect_target' => $site->domain,
                'redirect_scheme' => $site->ssl_enabled ? 'https' : 'http',
            ])->values()->all(),
            'has_force_ssl_redirect' => $forceSslDomains !== [],
            'force_ssl_domains' => $forceSslDomains,
            'has_pending_verification' => $unverified->isNotEmpty() && ! empty($site->verification_key),
            'pending_verification_domains' => $this->names($unverified),
        ];
    }

    private function serverBlocks(Site $site, Collection $domains): Collection
    {
        return $domains
            ->groupBy(fn (HostedDomain $domain): int|string => $site->ssl_enabled ? $domain->ssl_id ?? 'http' : 'http')
            ->map(function (Collection $domains, int|string $group) use ($site): array {
                $ssl = $group === 'http'
                    ? null
                    : $domains->first()->ssl ?? throw new RuntimeException("The certificate of {$domains->first()->domain} no longer exists.");

                return [
                    ...$this->listen($ssl, listensOnHttp: $ssl === null || ! $site->force_ssl),
                    'domains' => $this->names($domains),
                ];
            })
            ->values();
    }

    private function listen(?Ssl $ssl, bool $listensOnHttp): array
    {
        return [
            'listen_80' => $listensOnHttp,
            'listen_443' => $ssl !== null,
            'ssl_certificate_path' => $ssl?->certificate_path,
            'ssl_certificate_key_path' => $ssl?->pk_path,
        ];
    }

    private function names(Collection $domains): array
    {
        return $domains->map(fn (HostedDomain $domain): array => ['name' => $domain->domain])->values()->all();
    }

    private function redirect(Redirect $redirect): array
    {
        $isProxy = (int) $redirect->mode === Redirect::MODE_PROXY;

        return [
            'from' => $redirect->from,
            'to' => $redirect->to,
            'mode' => $redirect->mode,
            'is_proxy' => $isProxy,
            'is_websocket' => $isProxy && $redirect->websocket,
            'to_host' => $isProxy ? parse_url($redirect->to, PHP_URL_HOST) : '',
        ];
    }

    private function phpSocket(Site $site): string
    {
        return $site->isIsolated()
            ? "unix:/run/php/php{$site->php_version}-fpm-{$site->user}.sock"
            : "unix:/var/run/php/php{$site->php_version}-fpm.sock";
    }

    private function phpValue(Site $site): string
    {
        $upload = $site->phpSetting('upload_max_filesize') ?? $site->phpSetting('max_upload_size');
        $execution = $site->phpSetting('max_execution_time');

        return collect([
            'upload_max_filesize' => [$upload, 'M'],
            'post_max_size' => [$upload === null ? null : $site->phpSetting('post_max_size') ?? $upload, 'M'],
            'max_execution_time' => [$execution, ''],
            'max_input_time' => [$execution, ''],
            'memory_limit' => [$site->phpSetting('memory_limit'), 'M'],
            'max_input_vars' => [$site->phpSetting('max_input_vars'), ''],
        ])
            ->filter(fn (array $setting): bool => $setting[0] !== null)
            ->map(fn (array $setting, string $name): string => "{$name}={$setting[0]}{$setting[1]}")
            ->implode("\n");
    }
}
