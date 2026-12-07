<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\PortalAccessService;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportRedirects\Redirector;

class PortalLoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $intended = session()->pull('url.intended');
            $targetUrl = app(PortalAccessService::class)->resolvePostLoginUrl(
                user: $user,
                intendedUrl: is_string($intended) ? $intended : null,
            );

            return redirect()->to($targetUrl);
        }

        return redirect()->to(url('/receiving'));
    }
}
