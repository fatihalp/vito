<?php

namespace App\Actions\Webserver;

use App\Helpers\NginxConfigParser;
use Illuminate\Validation\ValidationException;

class ValidateNginxVhostChange
{
    private const array FREE_DIRECTIVES = [
        'add_header', 'allow', 'auth_basic', 'autoindex', 'charset', 'client_body_buffer_size', 'client_body_timeout',
        'client_max_body_size', 'default_type', 'deny', 'etag', 'expires', 'fastcgi_buffer_size', 'fastcgi_buffering',
        'fastcgi_buffers', 'fastcgi_busy_buffers_size', 'fastcgi_connect_timeout', 'fastcgi_hide_header',
        'fastcgi_intercept_errors', 'fastcgi_read_timeout', 'fastcgi_send_timeout', 'gzip', 'gzip_buffers',
        'gzip_comp_level', 'gzip_disable', 'gzip_http_version', 'gzip_min_length', 'gzip_proxied', 'gzip_static',
        'gzip_types', 'gzip_vary', 'http2', 'if_modified_since', 'internal', 'keepalive_requests', 'keepalive_timeout',
        'limit_rate', 'limit_rate_after', 'log_not_found', 'proxy_buffer_size', 'proxy_buffering', 'proxy_buffers',
        'proxy_busy_buffers_size', 'proxy_cache_bypass', 'proxy_connect_timeout', 'proxy_cookie_domain',
        'proxy_cookie_flags', 'proxy_cookie_path', 'proxy_hide_header', 'proxy_http_version', 'proxy_intercept_errors',
        'proxy_no_cache', 'proxy_pass_header', 'proxy_read_timeout', 'proxy_redirect', 'proxy_request_buffering',
        'proxy_send_timeout', 'proxy_set_header', 'proxy_ssl_server_name', 'return', 'satisfy', 'send_timeout',
        'server_tokens',
    ];

    private const array FREE_BLOCKS = ['location', 'limit_except'];

    private const array REUSABLE_BLOCKS = ['geo', 'map', 'split_clients', 'types', 'upstream'];

    private const array REUSABLE_WITH_VARIABLES = [
        'fastcgi_param', 'geo', 'limit_conn_zone', 'limit_req_zone', 'log_format', 'map', 'rewrite', 'server_name', 'set', 'split_clients',
    ];

    private const string LITERAL_PATH = '/(?!\S*\.\.)[\w\-./]*';

    public function validate(string $current, string $proposed): void
    {
        $currentStatements = NginxConfigParser::parse($current)
            ?? throw ValidationException::withMessages(['site_id' => 'The current vhost uses syntax that cannot be checked safely. Edit it in the panel.']);
        $statements = NginxConfigParser::parse($proposed)
            ?? throw ValidationException::withMessages(['vhost' => 'The vhost has invalid or unsupported Nginx syntax. Check quotes, braces, and semicolons.']);

        $this->ensureServerBlocks($statements);

        $existing = [];
        foreach ($currentStatements as $statement) {
            $existing[$this->identity($statement, $currentStatements)] = true;
        }

        foreach ($statements as $statement) {
            $isReused = isset($existing[$this->identity($statement, $statements)]) && $this->isReusable($statement);

            if (! $isReused && ! $this->isSafe($statement)) {
                throw ValidationException::withMessages(['vhost' => $this->rejection($statement)]);
            }
        }
    }

    private function ensureServerBlocks(array $statements): void
    {
        $serverBlocks = array_keys(array_filter($statements, $this->isServerBlock(...)));

        if ($serverBlocks === []) {
            throw ValidationException::withMessages(['vhost' => 'The vhost must contain at least one server block.']);
        }

        foreach ($serverBlocks as $serverBlock) {
            $names = array_column(array_filter($statements, fn (array $statement): bool => $statement['parent'] === $serverBlock), 'name');

            if (array_diff(['listen', 'server_name'], $names) !== []) {
                throw ValidationException::withMessages(['vhost' => 'Every server block must keep its listen and server_name directives.']);
            }
        }
    }

    private function identity(array $statement, array $statements): string
    {
        $scope = match (true) {
            $statement['parent'] === null => 'top level',
            $statement['name'] === 'alias' => $this->header($statements[$statement['parent']]),
            default => 'nested',
        };

        return implode("\0", [$scope, $statement['is_block'] ? 'block' : 'directive', $this->header($statement)]);
    }

    private function header(array $statement): string
    {
        return implode("\0", [$statement['name'], ...$statement['arguments']]);
    }

    private function isReusable(array $statement): bool
    {
        if ($statement['is_block'] && ! in_array($statement['name'], self::REUSABLE_BLOCKS, true)) {
            return false;
        }

        return in_array($statement['name'], self::REUSABLE_WITH_VARIABLES, true)
            || ! str_contains(implode(' ', $statement['arguments']), '$');
    }

    private function isSafe(array $statement): bool
    {
        if ($statement['parent'] === null) {
            return $this->isServerBlock($statement);
        }

        if ($statement['is_block']) {
            return in_array($statement['name'], self::FREE_BLOCKS, true)
                || ($statement['name'] === 'if' && $this->isSafeCondition($statement['arguments']));
        }

        return in_array($statement['name'], self::FREE_DIRECTIVES, true) || match ($statement['name']) {
            'access_log' => $statement['arguments'] === ['off'],
            'error_page' => $this->allMatch($statement['arguments'], '~\A(?:\d{3}|=(?:\d{3})?|@[\w\-]+|https?://\S+|'.self::LITERAL_PATH.')\z~'),
            'include' => in_array($statement['arguments'], [['fastcgi_params'], ['proxy_params']], true),
            'index' => $this->allMatch($statement['arguments'], '~\A[\w\-]+(?:\.[\w\-]+)*\z~'),
            'rewrite' => $this->isSafeRewrite($statement['arguments']),
            'try_files' => $this->isSafeTryFiles($statement['arguments']),
            default => false,
        };
    }

    private function isServerBlock(array $statement): bool
    {
        return $statement['parent'] === null
            && $statement['is_block']
            && $statement['name'] === 'server'
            && $statement['arguments'] === [];
    }

    private function isSafeCondition(array $arguments): bool
    {
        return preg_match(
            '/\A\( ?(?:\$\w+(?: (?:=|!=|!?~\*?) .+)?|!?-[defx] \$request_filename) ?\)\z/s',
            implode(' ', $arguments),
        ) === 1;
    }

    private function isSafeRewrite(array $arguments): bool
    {
        $replacement = $arguments[1] ?? '';

        return in_array($arguments[2] ?? null, ['redirect', 'permanent'], true)
            || preg_match('~\A(?:https?://\S+|'.self::LITERAL_PATH.'(?:\?\S*)?)\z~', $replacement) === 1;
    }

    private function isSafeTryFiles(array $arguments): bool
    {
        $fallback = array_pop($arguments) ?? '';
        $file = '(?:\$uri(?=[/.]|\z))?(?!\S*\.\.)[\w\-./]*';

        return $this->allMatch($arguments, '~\A'.$file.'\z~')
            && preg_match('~\A(?:=\d{3}|@[\w\-]+|'.self::LITERAL_PATH.'(?:\?\S*|\$is_args\$args)?|\$uri(?:/|\z))\z~', $fallback) === 1;
    }

    private function allMatch(array $arguments, string $pattern): bool
    {
        return array_all($arguments, fn (string $argument): bool => preg_match($pattern, $argument) === 1);
    }

    private function rejection(array $statement): string
    {
        $directive = mb_strimwidth(implode(' ', [$statement['name'], ...$statement['arguments']]), 0, 200, '…');

        return "\"{$directive}\" is not accepted. Directives that select files, upstreams, certificates, logs, or host names can only be kept as they are in the current vhost, without variables. Use the panel for this change.";
    }
}
