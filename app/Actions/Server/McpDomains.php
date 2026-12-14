<?php

namespace App\Actions\Server;

use App\Actions\HostedDomain\CreateHostedDomain;
use App\Actions\HostedDomain\UpdateHostedDomain;
use App\Actions\HostedDomain\VerifyHostedDomain;
use App\Enums\HostedDomainStatus;
use App\Enums\SslMethod;
use App\Models\HostedDomain;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class McpDomains
{
    public function __construct(
        private CreateHostedDomain $creator,
        private UpdateHostedDomain $updater,
        private VerifyHostedDomain $verifier,
    ) {}

    public function add(Site $site, User $user, array $input): array
    {
        Gate::forUser($user)->authorize('create', [HostedDomain::class, $site, $site->server]);

        return self::summary($this->creator->create($site, [
            'domain' => $input['new_domain'],
            'type' => $input['type'],
            'ssl_method' => SslMethod::LETSENCRYPT->value,
        ]));
    }

    public function enableSsl(Site $site, User $user, string $hostname): array
    {
        $hostedDomain = $site->hostedDomains()->where('domain', $hostname)->firstOrFail();
        Gate::forUser($user)->authorize('update', [$hostedDomain, $site, $site->server]);

        if ($hostedDomain->ssl_method === SslMethod::NONE) {
            $hostedDomain = $this->updater->update($hostedDomain, $site, [
                'domain' => $hostedDomain->domain,
                'type' => $hostedDomain->type->value,
                'ssl_method' => SslMethod::LETSENCRYPT->value,
            ]);
        }

        if ($hostedDomain->status === HostedDomainStatus::PENDING) {
            $this->verifier->queueCheck($hostedDomain);
        }

        return self::summary($hostedDomain);
    }

    public static function summary(HostedDomain $hostedDomain): array
    {
        return [
            'domain' => $hostedDomain->domain,
            'type' => $hostedDomain->type->getText(),
            'status' => $hostedDomain->status->getText(),
            'status_color' => $hostedDomain->status->getColor(),
            'ssl_method' => $hostedDomain->ssl_method->getText(),
            'ssl_expires_at' => $hostedDomain->ssl?->expires_at,
            'error' => $hostedDomain->error,
        ];
    }
}
