<?php

namespace SandTrap;

use Illuminate\Mail\MailManager;
use Illuminate\Support\ServiceProvider;

class SandTrapServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/sandtrap.php', 'sandtrap');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/config/sandtrap.php' => config_path('sandtrap.php'),
        ], 'sandtrap-config');

        $this->app->resolving('mail.manager', function (MailManager $mailManager) {
            $mailManager->extend('sandtrap', function () {
                return new SandTrapTransport(
                    config('sandtrap.token'),
                    config('sandtrap.url'),
                );
            });
        });
    }
}
