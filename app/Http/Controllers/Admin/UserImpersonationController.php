<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Pages\Dashboard;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\UserImpersonationService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserImpersonationController extends Controller
{
    public function start(Request $request, User $user, UserImpersonationService $impersonation): RedirectResponse
    {
        /** @var ?User $impersonator */
        $impersonator = Auth::guard('web')->user();

        abort_unless(UserImpersonationService::canImpersonate($impersonator, $user), 403);

        $returnUrl = $request->input('return_url');
        $started = $impersonation->start(
            impersonator: $impersonator,
            target: $user,
            returnUrl: is_string($returnUrl) ? $returnUrl : url()->previous(),
        );

        abort_unless($started, 403);

        Notification::make()
            ->title('Mode Impersonate Aktif')
            ->body("Anda sekarang masuk sebagai {$user->name}.")
            ->warning()
            ->send();

        return redirect()->to(app(PortalAccessService::class)->resolveImpersonationLandingUrl($user));
    }

    public function leave(UserImpersonationService $impersonation): RedirectResponse
    {
        if (! UserImpersonationService::isImpersonating()) {
            return redirect()->to(Dashboard::getUrl());
        }

        $returnUrl = UserImpersonationService::returnUrl();
        $impersonator = $impersonation->leave();

        if (! $impersonator instanceof User) {
            return redirect()->to(url('/receiving/login'));
        }

        Notification::make()
            ->title('Kembali ke Akun Developer')
            ->body("Anda kembali masuk sebagai {$impersonator->name}.")
            ->success()
            ->send();

        return redirect()->to($returnUrl);
    }
}
