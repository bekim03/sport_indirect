<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot()
    {
        $this->registerPolicies();

        // Gate for admin access
        Gate::define('access-admin', function (User $user) {
            return $user->userRole === 'Admin';
        });

        // Gate for user access
        Gate::define('access-user', function (User $user) {
            return $user->userRole === 'User';
        });

        Gate::define('access-user-admin', function (User $user) {
            return $user->userRole === 'User' || $user->userRole === 'Admin';
        });
    }
}