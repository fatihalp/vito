<?php

namespace App\Providers;

use App\DNSProviders\Cloudflare;
use App\DNSProviders\DigitalOcean;
use App\DTOs\DynamicField;
use App\DTOs\DynamicForm;
use App\Registries\RegisterDNSProvider;
use Illuminate\Support\ServiceProvider;

class DNSProviderServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->cloudflare();
        $this->digitalOcean();
    }

    private function cloudflare(): void
    {
        RegisterDNSProvider::make(Cloudflare::id())
            ->label('Cloudflare')
            ->handler(Cloudflare::class)
            ->form(
                DynamicForm::make([
                    DynamicField::make('info')
                        ->alert()
                        ->label('How to create your Cloudflare API Token')
                        ->description("1. Open Cloudflare Dashboard → My Profile → API Tokens.\n2. Click \"Create Token\" → \"Create Custom Token\" (Get started).\n3. Under Permissions, configure:\n   • Zone — Zone — Read\n   • Zone — DNS — Edit\n4. Under Zone Resources, select \"Include — All zones\" (or specific zones).\n5. Click \"Continue to summary\" → \"Create Token\" and copy your token.")
                        ->link('Open Cloudflare API Tokens', 'https://dash.cloudflare.com/profile/api-tokens'),
                    DynamicField::make('token')
                        ->text()
                        ->label('API Token')
                        ->placeholder('Paste your Cloudflare API token')
                        ->description('API Token with Zone:Read and DNS:Edit permissions'),
                ])
            )
            ->editForm(
                DynamicForm::make([
                    DynamicField::make('token')
                        ->passwordWithToggle()
                        ->label('API Token')
                        ->description('Leave empty to keep the current token'),
                ])
            )
            ->proxyTypes(['A', 'AAAA', 'CNAME'])
            ->supportsCreatedAt(true)
            ->register();
    }

    private function digitalOcean(): void
    {
        RegisterDNSProvider::make(DigitalOcean::id())
            ->label('DigitalOcean')
            ->handler(DigitalOcean::class)
            ->form(
                DynamicForm::make([
                    DynamicField::make('info')
                        ->alert()
                        ->label('Create a DigitalOcean API token')
                        ->description('In the DigitalOcean team that owns this DNS zone, generate a personal access token with custom scopes domain:read and domain:update.')
                        ->link('Open DigitalOcean API Tokens', 'https://cloud.digitalocean.com/account/api/tokens'),
                    DynamicField::make('domain')
                        ->text()
                        ->label('DNS Zone')
                        ->placeholder('example.com')
                        ->description('This profile can access only this DNS zone.'),
                    DynamicField::make('token')
                        ->password()
                        ->label('API Token'),
                ])
            )
            ->editForm(
                DynamicForm::make([
                    DynamicField::make('token')
                        ->passwordWithToggle()
                        ->label('API Token')
                        ->description('Leave empty to keep the current token'),
                ])
            )
            ->supportsCreatedAt(false)
            ->register();
    }
}
