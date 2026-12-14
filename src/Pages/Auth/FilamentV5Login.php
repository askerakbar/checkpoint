<?php

namespace AskerAkbar\Checkpoint\Pages\Auth;

use AskerAkbar\Checkpoint\Auth\LoginProtection;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use SensitiveParameter;

if (! class_exists(BaseLogin::class)) {
    return;
}

class FilamentV5Login extends BaseLogin
{
    protected function rateLimit($maxAttempts, $decaySeconds = 60, $method = null, $component = null)
    {
        $method ??= debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2)[1]['function'];

        if ($method !== 'authenticate' || $component !== null) {
            parent::rateLimit($maxAttempts, $decaySeconds, $method, $component);

            return;
        }

        // Native login calls this for the password stage. MFA has its own rate limits.
        app(LoginProtection::class)->ensureNotLockedOut(static::class, $method);
    }

    protected function fireFailedEvent(Guard $guard, ?Authenticatable $user, #[SensitiveParameter] array $credentials): void
    {
        app(LoginProtection::class)->recordFailure((string) ($credentials['email'] ?? ''));

        parent::fireFailedEvent($guard, $user, $credentials);
    }
}
