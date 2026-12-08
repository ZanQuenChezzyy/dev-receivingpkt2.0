<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\PortalAccessService;
use Caresome\FilamentAuthDesigner\Pages\Auth\Login as BaseLogin;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\MultiFactor\Contracts\HasBeforeChallengeHook;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $user = Filament::auth()->user();
            if ($user instanceof User) {
                $target = app(PortalAccessService::class)->resolvePostLoginUrl(
                    user: $user,
                    preferredPanelId: Filament::getCurrentPanel()?->getId(),
                );
                redirect()->intended($target);
            } else {
                redirect()->intended(Filament::getUrl());
            }
        }

        $this->form->fill();
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        /** @var SessionGuard $authGuard */
        $authGuard = Filament::auth();

        /** @phpstan-ignore-next-line */
        $authProvider = $authGuard->getProvider();
        $credentials = $this->getCredentialsFromFormData($data);

        $user = $authProvider->retrieveByCredentials($credentials);

        if ((! $user) || (! $authProvider->validateCredentials($user, $credentials))) {
            $this->userUndertakingMultiFactorAuthentication = null;

            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        if (
            filled($this->userUndertakingMultiFactorAuthentication) &&
            (decrypt($this->userUndertakingMultiFactorAuthentication) === $user->getAuthIdentifier())
        ) {
            if ($this->isMultiFactorChallengeRateLimited($user)) {
                return null;
            }

            $this->multiFactorChallengeForm->validate();
        } else {
            foreach (Filament::getMultiFactorAuthenticationProviders() as $multiFactorAuthenticationProvider) {
                if (! $multiFactorAuthenticationProvider->isEnabled($user)) {
                    continue;
                }

                $this->userUndertakingMultiFactorAuthentication = encrypt($user->getAuthIdentifier());

                if ($multiFactorAuthenticationProvider instanceof HasBeforeChallengeHook) {
                    $multiFactorAuthenticationProvider->beforeChallenge($user);
                }

                break;
            }

            if (filled($this->userUndertakingMultiFactorAuthentication)) {
                $this->multiFactorChallengeForm->fill();

                return null;
            }
        }

        // Login tunggal Departemen PP&P: izinkan autentikasi dari halaman login portal mana pun
        // selama akun memiliki akses minimal 1 portal PP&P atau layanan User Departemen,
        // lalu PortalLoginResponse mengarahkan otomatis ke portal sesuai perannya.
        if (! $authGuard->attemptWhen($credentials, function (Authenticatable $authenticatable): bool {
            if (! $authenticatable instanceof User) {
                return true;
            }

            return app(PortalAccessService::class)->canAuthenticateAcrossPortals($authenticatable);
        }, $data['remember'] ?? false)) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        session()->put('pkt_login_curtain', [
            'token' => (string) Str::uuid(),
        ]);

        return app(LoginResponse::class);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('email')
                    ->label('Email')
                    ->placeholder('Masukkan Email')
                    ->email()
                    ->required()
                    ->autocomplete()
                    ->autofocus()
                    ->extraInputAttributes(['tabindex' => 1]),

                TextInput::make('password')
                    ->label('Kata Sandi')
                    ->placeholder('Masukkan Kata Sandi')
                    ->hint(filament()->hasPasswordReset() ? new HtmlString(Blade::render('<x-filament::link :href="filament()->getRequestPasswordResetUrl()" tabindex="3"> {{ __(\'filament-panels::pages/auth/login.actions.request_password_reset.label\') }}</x-filament::link>')) : null)
                    ->password()
                    ->revealable(filament()->arePasswordsRevealable())
                    ->autocomplete('current-password')
                    ->required()
                    ->extraInputAttributes(['tabindex' => 2]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
        ];
    }

    protected function throwFailureValidationException(): never
    {
        $data = $this->form->getState();
        $user = User::where('email', $data['email'] ?? null)->first();

        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages([
                'data.email' => 'Akun Anda dinonaktifkan. Silakan hubungi Developer.',
            ]);
        }

        if (
            $user instanceof User
            && filled($data['password'] ?? null)
            && app('hash')->check((string) $data['password'], (string) $user->password)
            && ! app(PortalAccessService::class)->canAuthenticateAcrossPortals($user)
        ) {
            throw ValidationException::withMessages([
                'data.email' => 'Akun Anda belum memiliki peran atau akses portal PP&P. Silakan hubungi Developer.',
            ]);
        }

        parent::throwFailureValidationException();
    }
}
