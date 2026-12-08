<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate as BaseAuthenticate;

class FilamentPortalAuthenticate extends BaseAuthenticate
{
    protected function redirectTo($request): ?string
    {
        return url('/portal/login');
    }
}
