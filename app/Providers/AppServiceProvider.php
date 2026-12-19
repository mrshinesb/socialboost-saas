<?php

namespace App\Providers;

use App\Services\Branding;
use Illuminate\Mail\Events\MessageSending;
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
        Event::listen(MessageSending::class, function (MessageSending $event) {
            if (str_contains((string) $event->message->getHtmlBody(), 'cid:socialboost-logo')) {
                $event->message->embedFromPath(app(Branding::class)->path(), 'socialboost-logo', 'image/png');
            }
        });
    }
}
