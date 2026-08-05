<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('isAdmin', function (User $user) {
            return $user->role === 'admin';
        });
    
        Gate::define('isTeacher', function (User $user) {
            return $user->role === 'teacher';
        });

        Gate::define('useAiAssistant', function (User $user) {
            return in_array($user->role, ['admin', 'teacher', 'staff']);
        });
    }
}
