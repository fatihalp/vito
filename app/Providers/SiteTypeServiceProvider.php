<?php

namespace App\Providers;

use App\DTOs\DynamicField;
use App\DTOs\DynamicForm;
use App\Enums\LoadBalancerMethod;
use App\Registries\RegisterSiteFeature;
use App\Registries\RegisterSiteFeatureAction;
use App\Registries\RegisterSiteType;
use App\SiteFeatures\ModernDeployment\Configuration;
use App\SiteFeatures\ModernDeployment\Disable;
use App\SiteFeatures\ModernDeployment\Enable;
use App\SiteTypes\Blank;
use App\SiteTypes\HtmlSite;
use App\SiteTypes\BunSite;
use App\SiteTypes\Laravel;
use App\SiteTypes\LoadBalancer;
use App\SiteTypes\NodeSite;
use App\SiteTypes\PHPBlank;
use App\SiteTypes\PHPMyAdmin;
use App\SiteTypes\PHPSite;
use App\SiteTypes\VitoSite;
use App\Tooling\NodeTooling;
use App\Tooling\PnpmTooling;
use App\Tooling\YarnTooling;
use Illuminate\Support\ServiceProvider;

class SiteTypeServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->vito();
        $this->laravel();
        $this->php();
        $this->phpBlank();
        $this->html();
        $this->nodeSite();
        $this->bunSite();
        $this->blank();
        $this->loadBalancer();
        $this->phpMyAdmin();
    }

    private function php(): void
    {
        RegisterSiteType::make(PHPSite::id())
            ->label('PHP')
            ->handler(PHPSite::class)
            ->form(DynamicForm::make([
                DynamicField::make('php_version')
                    ->component()
                    ->label('PHP Version'),
                DynamicField::make('source_control')
                    ->component()
                    ->label('Source Control'),
                DynamicField::make('repository')
                    ->text()
                    ->component()
                    ->label('Repository'),
                DynamicField::make('branch')
                    ->component()
                    ->label('Branch'),
                DynamicField::make('web_directory')
                    ->text()
                    ->label('Web Directory')
                    ->placeholder('e.g., public, www, dist (leave empty for root)')
                    ->description('The relative path of your website from /home/vito/your-domain/'),
                DynamicField::make('package_manager')
                    ->toolingSelector(
                        [NodeTooling::class, PnpmTooling::class, YarnTooling::class],
                        [NodeTooling::class => 'npm'],
                        null,
                        true,
                    )
                    ->label('Package Manager')
                    ->description('JavaScript package manager used to build front-end assets during deployment.'),
            ]))
            ->register();
    }

    private function phpBlank(): void
    {
        RegisterSiteType::make(PHPBlank::id())
            ->label('PHP Blank')
            ->handler(PHPBlank::class)
            ->form(DynamicForm::make([
                DynamicField::make('php_version')
                    ->component()
                    ->label('PHP Version'),
                DynamicField::make('web_directory')
                    ->text()
                    ->label('Web Directory')
                    ->placeholder('e.g., public, www, dist (leave empty for root)')
                    ->description('The relative path of your website from /home/vito/your-domain/'),
                DynamicField::make('package_manager')
                    ->toolingSelector(
                        [NodeTooling::class, PnpmTooling::class, YarnTooling::class],
                        [NodeTooling::class => 'npm'],
                        null,
                        true,
                    )
                    ->label('Package Manager')
                    ->description('JavaScript package manager used to build front-end assets during deployment.'),
            ]))
            ->register();
    }

    private function html(): void
    {
        RegisterSiteType::make(HtmlSite::id())
            ->label('HTML (index.html)')
            ->handler(HtmlSite::class)
            ->form(DynamicForm::make([
                DynamicField::make('source_control')
                    ->component()
                    ->label('Source Control'),
                DynamicField::make('repository')
                    ->text()
                    ->component()
                    ->label('Repository'),
                DynamicField::make('branch')
                    ->component()
                    ->label('Branch'),
                DynamicField::make('web_directory')
                    ->text()
                    ->label('Web Directory')
                    ->placeholder('e.g., public, dist (leave empty for root)')
                    ->description('The relative path of your index.html from /home/vito/your-domain/'),
            ]))
            ->register();
    }

    private function laravel(): void
    {
        RegisterSiteType::make(Laravel::id())
            ->label('Laravel')
            ->handler(Laravel::class)
            ->form(DynamicForm::make([
                DynamicField::make('php_version')
                    ->component()
                    ->label('PHP Version'),
                DynamicField::make('source_control')
                    ->component()
                    ->label('Source Control'),
                DynamicField::make('web_directory')
                    ->text()
                    ->label('Web Directory')
                    ->default('public')
                    ->placeholder('e.g., public, www, dist (leave empty for root)')
                    ->description('The relative path of your website from /home/vito/your-domain/'),
                DynamicField::make('repository')
                    ->text()
                    ->label('Repository')
                    ->placeholder('organization/repository'),
                DynamicField::make('branch')
                    ->text()
                    ->label('Branch')
                    ->default('main'),
                DynamicField::make('package_manager')
                    ->toolingSelector(
                        [NodeTooling::class, PnpmTooling::class, YarnTooling::class],
                        [NodeTooling::class => 'npm'],
                        NodeTooling::class,
                    )
                    ->label('Package Manager')
                    ->description('JavaScript package manager used to build front-end assets during deployment.'),
            ]))
            ->register();
        RegisterSiteFeature::make(Laravel::id(), 'modern-deployment')
            ->label('Modern Deployment (beta)')
            ->description('Enables zero downtime deployment')
            ->register();
        RegisterSiteFeatureAction::make(Laravel::id(), 'modern-deployment', 'enable')
            ->label('Enable')
            ->handler(Enable::class)
            ->register();
        RegisterSiteFeatureAction::make(Laravel::id(), 'modern-deployment', 'disable')
            ->label('Disable')
            ->handler(Disable::class)
            ->register();
        RegisterSiteFeatureAction::make(Laravel::id(), 'modern-deployment', 'configuration')
            ->label('Configure')
            ->handler(Configuration::class)
            ->register();
    }

    private function nodeSite(): void
    {
        RegisterSiteType::make(NodeSite::id())
            ->label('Node.js')
            ->handler(NodeSite::class)
            ->form(DynamicForm::make(NodeSite::formFields()))
            ->register();
    }

    private function bunSite(): void
    {
        RegisterSiteType::make(BunSite::id())
            ->label('Bun')
            ->handler(BunSite::class)
            ->form(DynamicForm::make(BunSite::formFields()))
            ->register();
    }

    private function blank(): void
    {
        RegisterSiteType::make(Blank::id())
            ->label('Blank (Reverse Proxy)')
            ->handler(Blank::class)
            ->form(DynamicForm::make(Blank::formFields()))
            ->register();
    }

    public function loadBalancer(): void
    {
        RegisterSiteType::make(LoadBalancer::id())
            ->label('Load Balancer')
            ->handler(LoadBalancer::class)
            ->form(DynamicForm::make([
                DynamicField::make('method')
                    ->select()
                    ->label('Load Balancing Method')
                    ->options([
                        LoadBalancerMethod::IP_HASH->value,
                        LoadBalancerMethod::ROUND_ROBIN->value,
                        LoadBalancerMethod::LEAST_CONNECTIONS->value,
                    ]),
            ]))
            ->register();
    }

    public function phpMyAdmin(): void
    {
        RegisterSiteType::make(PHPMyAdmin::id())
            ->label('PHPMyAdmin')
            ->handler(PHPMyAdmin::class)
            ->form(DynamicForm::make([
                DynamicField::make('php_version')
                    ->component()
                    ->label('PHP Version'),
            ]))
            ->register();
    }

    private function vito(): void
    {
        RegisterSiteType::make(VitoSite::id())
            ->label('Vito Config')
            ->handler(VitoSite::class)
            ->form(DynamicForm::make([
                DynamicField::make('source_control')
                    ->component()
                    ->label('Source Control'),
                DynamicField::make('repository')
                    ->text()
                    ->component()
                    ->label('Repository'),
                DynamicField::make('branch')
                    ->component()
                    ->default('main'),
            ]))
            ->register();
    }
}
