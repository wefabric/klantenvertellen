<?php

namespace Wefabric\Klantenvertellen;

use Illuminate\Support\ServiceProvider;

class KlantenvertellenServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/klantenvertellen.php', 'klantenvertellen');

        $this->app->singleton(KlantenvertellenService::class, function ($app) {
            return new KlantenvertellenService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/klantenvertellen.php' => config_path('klantenvertellen.php'),
            ], 'klantenvertellen-config');
        }
    }
}
