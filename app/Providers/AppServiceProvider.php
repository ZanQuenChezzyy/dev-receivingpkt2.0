<?php

namespace App\Providers;

use App\Http\Responses\PortalLoginResponse;
use App\Http\Responses\PortalLogoutResponse;
use App\Models\SparepartMasterPlanner;
use App\Models\SparepartMasterPlantArea;
use App\Models\SparepartMasterUser;
use App\Models\User;
use App\Policies\SparepartMasterPolicy;
use Filament\Actions\ActionGroup;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginResponse::class, PortalLoginResponse::class);
        $this->app->bind(LogoutResponse::class, PortalLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function (mixed $user, string $ability): ?bool {
            if ($user instanceof User && $user->hasRole('Developer')) {
                return true;
            }

            return null;
        });

        Gate::policy(SparepartMasterUser::class, SparepartMasterPolicy::class);
        Gate::policy(SparepartMasterPlanner::class, SparepartMasterPolicy::class);
        Gate::policy(SparepartMasterPlantArea::class, SparepartMasterPolicy::class);

        DatePicker::configureUsing(function (DatePicker $component) {
            $component->displayFormat('d F Y');
        });

        ActionGroup::configureUsing(function (ActionGroup $group) {
            $group->dropdownTeleport();
        });
    }
}
