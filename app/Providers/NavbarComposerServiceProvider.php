<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class NavbarComposerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Navbar + Sidebar SIPADI
        View::composer(
            '*',
            \App\View\Composers\NavbarNotificationComposer::class
        );
    }
}
