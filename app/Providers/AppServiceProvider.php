<?php

namespace App\Providers;

use App\Listeners\BroadcastDatabaseNotificationToWebsocket;
use App\Listeners\SendFcmOnDatabaseNotification;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(NotificationSent::class, BroadcastDatabaseNotificationToWebsocket::class);
        Event::listen(NotificationSent::class, SendFcmOnDatabaseNotification::class);
    }
}
