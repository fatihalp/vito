<?php

namespace App\Actions\Webserver;

use App\Models\HostedDomain;
use App\Models\Site;

class GenerateNginxConfig extends AbstractGenerateConfig
{
    
    private array $forceSSLDomains = [];

    public function defaultTemplate(): string
    {
        return file_get_contents(resource_path('views/ssh/services/webserver/nginx/vhost.mustache'));
    }

    protected function suspendedTemplate(): string
    {
        return file_get_contents(resource_path('views/ssh/services/webserver/nginx/suspended-vhost.mustache'));
    }

    protected function buildServerBlockKeys(bool $hasSsl, string $sslCertPath, string $sslKeyPath, Site $site): array
    {
        return [
            'listen_80' => $hasSsl ? ! $site->force_ssl : true,
            'listen_443' => $hasSsl,
            'ssl_certificate_path' => $sslCertPath,
            'ssl_certificate_key_path' => $sslKeyPath,
        ];
    }

    protected function buildPhpSocket(Site $site): string
    {
        if ($site->isIsolated()) {
            return "unix:/run/php/php{$site->php_version}-fpm-{$site->user}.sock";
        }

        return "unix:/var/run/php/php{$site->php_version}-fpm.sock";
    }

    protected function buildRedirectEntry(object $redirect, bool $isProxy): array
    {
        return [
            'from' => $redirect->from,
            'to' => $redirect->to,
            'mode' => $redirect->mode,
            'is_proxy' => $isProxy,
            'is_websocket' => $isProxy && (bool) $redirect->websocket,
            'to_host' => $isProxy ? parse_url($redirect->to, PHP_URL_HOST) : '',
        ];
    }

    protected function transformDomains(array $domains, bool $httpOnly): array
    {
        return $domains;
    }

    protected function enrichServerBlock(array $block, array $data): array
    {
        $block['client_max_body_size'] = $data['php_max_upload_size'] !== null
            ? $data['php_max_upload_size'].'M'
            : false;
        $block['fastcgi_read_timeout'] = $data['php_max_execution_time'] !== null
            ? $data['php_max_execution_time'].'s'
            : false;

        return $block;
    }

    protected function buildRedirectBlock(HostedDomain $hd, string $primaryDomain, Site $site): array
    {
        $hasSsl = $hd->ssl_id && $hd->ssl;
        $redirectScheme = $site->ssl_enabled ? 'https' : 'http';

        return [
            'listen_80' => true,
            'listen_443' => (bool) $hasSsl,
            'ssl_certificate_path' => $hasSsl ? $hd->ssl->certificate_path : '',
            'ssl_certificate_key_path' => $hasSsl ? $hd->ssl->pk_path : '',
            'domains' => [['name' => $hd->domain]],
            'redirect_target' => $primaryDomain,
            'redirect_scheme' => $redirectScheme,
        ];
    }

    protected function buildData(Site $site): array
    {
        $this->forceSSLDomains = [];

        return parent::buildData($site);
    }

    protected function finalizeData(array $data, Site $site): array
    {
        if ($site->force_ssl && $site->ssl_enabled) {
            foreach ($data['server_blocks'] as $block) {
                if ($block['listen_443'] ?? false) {
                    foreach ($block['domains'] as $domain) {
                        $this->forceSSLDomains[] = $domain;
                    }
                }
            }
        }

        $data['has_force_ssl_redirect'] = ! empty($this->forceSSLDomains);
        $data['force_ssl_domains'] = $this->forceSSLDomains;

        return $data;
    }
}
