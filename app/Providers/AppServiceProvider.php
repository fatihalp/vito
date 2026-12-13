<?php

namespace App\Providers;

use App\Events\SocketEvent;
use App\Helpers\FTP;
use App\Helpers\Notifier;
use App\Helpers\SFTP;
use App\Helpers\SSH;
use App\Listeners\RecordUserLogin;
use App\Listeners\SocketEventListener;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    
    public function register(): void {}

    public function boot(): void
    {
        ResourceCollection::withoutWrapping();

        
        $this->app->bind('ssh', fn (): SSH => new SSH);
        $this->app->bind('notifier', fn (): Notifier => new Notifier);
        $this->app->bind('ftp', fn (): FTP => new FTP);
        $this->app->bind('sftp', fn (): SFTP => new SFTP);


        if (config('app.force_https')) {
            URL::forceHttps();
        }

        Event::listen(SocketEvent::class, SocketEventListener::class);
        Event::listen(Login::class, RecordUserLogin::class);
    }
}
