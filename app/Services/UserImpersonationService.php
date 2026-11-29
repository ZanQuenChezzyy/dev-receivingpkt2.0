<?php

namespace App\Services;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserImpersonationService
{
    public const SESSION_IMPERSONATOR_ID = 'pkt_impersonator_id';

    public const SESSION_IMPERSONATOR_NAME = 'pkt_impersonator_name';

    public const SESSION_RETURN_URL = 'pkt_impersonator_return_url';

    public const SESSION_STARTED_AT = 'pkt_impersonated_at';

    public static function canStartImpersonation(?User $impersonator): bool
    {
        if (! $impersonator instanceof User) {
            return false;
        }

        if (self::isImpersonating()) {
            return false;
        }

        try {
            return $impersonator->hasRole('Developer');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function canImpersonate(?User $impersonator, User $target): bool
    {
        if (! self::canStartImpersonation($impersonator)) {
            return false;
        }

        if ((int) $impersonator->getKey() === (int) $target->getKey()) {
            return false;
        }

        if (! (bool) ($target->is_active ?? true)) {
            return false;
        }

        try {
            return $target->roles()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public static function isImpersonating(): bool
    {
        return session()->has(self::SESSION_IMPERSONATOR_ID);
    }

    public static function impersonatorId(): ?int
    {
        $id = session()->get(self::SESSION_IMPERSONATOR_ID);

        return is_numeric($id) ? (int) $id : null;
    }

    public static function impersonatorName(): ?string
    {
        $name = session()->get(self::SESSION_IMPERSONATOR_NAME);

        return is_string($name) && trim($name) !== '' ? $name : null;
    }

    public static function impersonator(): ?User
    {
        $id = self::impersonatorId();

        return $id !== null ? User::query()->find($id) : null;
    }

    public static function returnUrl(): string
    {
        $stored = session()->get(self::SESSION_RETURN_URL);

        if (is_string($stored) && self::isSafeLocalAdminUrl($stored)) {
            return $stored;
        }

        try {
            return UserResource::getUrl('index');
        } catch (\Throwable) {
            return url('/admin');
        }
    }

    public function start(User $impersonator, User $target, ?string $returnUrl = null): bool
    {
        if (! self::canImpersonate($impersonator, $target)) {
            return false;
        }

        $safeReturnUrl = ($returnUrl !== null && self::isSafeLocalAdminUrl($returnUrl))
            ? $returnUrl
            : self::defaultUsersUrl();

        session()->put([
            self::SESSION_IMPERSONATOR_ID => (int) $impersonator->getKey(),
            self::SESSION_IMPERSONATOR_NAME => $impersonator->name,
            self::SESSION_RETURN_URL => $safeReturnUrl,
            self::SESSION_STARTED_AT => now()->toIso8601String(),
        ]);

        Auth::guard('web')->login($target);
        session()->put('password_hash_web', $target->getAuthPassword());
        session()->regenerate();

        Log::info('Developer started user impersonation', [
            'impersonator_id' => $impersonator->getKey(),
            'impersonator_name' => $impersonator->name,
            'target_user_id' => $target->getKey(),
            'target_user_name' => $target->name,
            'ip' => request()?->ip(),
        ]);

        return true;
    }

    public function leave(): ?User
    {
        $impersonatorId = self::impersonatorId();
        $currentTarget = Auth::guard('web')->user();

        self::clearSessionKeys();

        if ($impersonatorId === null) {
            return null;
        }

        $impersonator = User::query()->find($impersonatorId);

        if (
            ! $impersonator instanceof User ||
            ! (bool) ($impersonator->is_active ?? true) ||
            ! $impersonator->hasRole('Developer')
        ) {
            Auth::guard('web')->logout();
            session()->invalidate();
            session()->regenerateToken();

            return null;
        }

        Auth::guard('web')->login($impersonator);
        session()->put('password_hash_web', $impersonator->getAuthPassword());
        session()->regenerate();

        Log::info('Developer left user impersonation', [
            'impersonator_id' => $impersonator->getKey(),
            'impersonator_name' => $impersonator->name,
            'target_user_id' => $currentTarget?->getKey(),
            'target_user_name' => $currentTarget instanceof User ? $currentTarget->name : null,
            'ip' => request()?->ip(),
        ]);

        return $impersonator;
    }

    public static function clearSessionKeys(): void
    {
        session()->forget([
            self::SESSION_IMPERSONATOR_ID,
            self::SESSION_IMPERSONATOR_NAME,
            self::SESSION_RETURN_URL,
            self::SESSION_STARTED_AT,
        ]);
    }

    protected static function isSafeLocalAdminUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return false;
        }

        if (Str::startsWith($trimmed, '/admin')) {
            return ! Str::startsWith($trimmed, '//');
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $urlHost = parse_url($trimmed, PHP_URL_HOST);
        $urlPath = (string) parse_url($trimmed, PHP_URL_PATH);

        return $appHost !== null
            && $urlHost === $appHost
            && Str::startsWith($urlPath, '/admin');
    }

    protected static function defaultUsersUrl(): string
    {
        try {
            return UserResource::getUrl('index');
        } catch (\Throwable) {
            return url('/admin');
        }
    }
}
