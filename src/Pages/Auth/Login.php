<?php

namespace AskerAkbar\Checkpoint\Pages\Auth;

use AskerAkbar\Checkpoint\Auth\LoginProtection;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;

if (! class_exists(BaseLogin::class)) {
    return;
}

class Login extends BaseLogin
{
    protected static string $view = 'checkpoint::login';

    public function authenticate(): ?LoginResponse
    {
        $protection = app(LoginProtection::class);
        $panel = Filament::getCurrentPanel();

        try {
            $protection->ensureNotLockedOut(static::class, __FUNCTION__);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $guard = Filament::auth();

        if (! $guard->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $protection->recordFailure($data['email']);
            $this->throwFailureValidationException();
        }

        $user = $guard->user();

        if ($user instanceof FilamentUser && ! $user->canAccessPanel($panel)) {
            $guard->logout();

            $protection->recordFailure($data['email']);
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }
}
