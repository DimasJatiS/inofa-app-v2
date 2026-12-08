<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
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
        // The rules shown on the register and reset-password pages (x-password-requirements):
        // at least 8 characters, 1 uppercase letter and 1 number
        Password::defaults(fn () => Password::min(8)->numbers()->rules([
            function (string $attribute, mixed $value, \Closure $fail) {
                if (! preg_match('/\p{Lu}/u', (string) $value)) {
                    $fail('The :attribute field must contain at least one uppercase letter.');
                }
            },
        ]));
    }
}
