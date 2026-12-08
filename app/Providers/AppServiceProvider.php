<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;
use App\Models\User;
use App\Models\Conversation;



class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Overrides Chatify's own binding (package providers register first)
        $this->app->bind('ChatifyMessenger', \App\Support\SafeChatifyMessenger::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Add gates or policies here if needed
    }
}
