<?php

namespace App\Providers;

use App\Support\Chats;
use App\Support\Visitor;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Built on first use, after the cookie has been decrypted.
        $this->app->scoped(Visitor::class, fn ($app) => Visitor::fromRequest($app['request']));
        $this->app->scoped(Chats::class, fn ($app) => Chats::fromRequest($app['request']));
    }

    public function boot(): void
    {
        View::composer('layouts.app', fn ($view) => $view->with('visitor', app(Visitor::class)));
        View::composer(['layouts.app', 'components.donor-row', 'contact', 'messages'], fn ($view) => $view->with('chats', app(Chats::class)));
    }
}
