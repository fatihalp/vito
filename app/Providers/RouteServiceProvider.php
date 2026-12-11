<?php

namespace App\Providers;

use App\Http\Middleware\AuthenticateServerMcp;
use App\Mcp\ManagedServer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

class RouteServiceProvider extends ServiceProvider
{
    
    public const HOME = '/';

    
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function (): void {
            Route::middleware(['throttle:mcp', AuthenticateServerMcp::class])
                ->where(['server' => '[0-9]+'])
                ->group(function (): void {
                    Mcp::web('/servers/{server}/mcp', ManagedServer::class)->name('servers.mcp');
                });
        });
    }

    
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('webhook', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
    }
}
