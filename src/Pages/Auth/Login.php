<?php

namespace AskerAkbar\Checkpoint\Pages\Auth;

use AskerAkbar\Checkpoint\Notifications\CheckpointAccountLockoutNotification;
use AskerAkbar\Checkpoint\Settings\CheckpointSettings;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class Login extends BaseLogin
{
    protected static string $view = 'checkpoint::login';

    public function authenticate(): ?LoginResponse
    {
        $settings = app(CheckpointSettings::class);
        $panel = Filament::getCurrentPanel();
        $scope = 'checkpoint:' . $panel->getId();
        $ipAddress = request()->ip();
        $key = $scope . ':login:' . hash('sha256', (string) $ipAddress);

        $lockKey = $key . ':locked';

        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            $this->getRateLimitedNotification(new TooManyRequestsException(
                static::class,
                __FUNCTION__,
                $ipAddress,
                RateLimiter::availableIn($lockKey),
            ))?->send();

            return null;
        }

        $data = $this->form->getState();
        $guard = Filament::auth();

        if (! $guard->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $this->recordFailure($key, $scope, $settings, $data['email'], $ipAddress);
            $this->throwFailureValidationException();
        }

        $user = $guard->user();

        if ($user instanceof FilamentUser && ! $user->canAccessPanel($panel)) {
            $guard->logout();

            $this->recordFailure($key, $scope, $settings, $data['email'], $ipAddress);
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    private function recordFailure(string $key, string $scope, CheckpointSettings $settings, string $email, ?string $ipAddress): void
    {
        $attempts = RateLimiter::hit($key, $settings->lockout_duration);

        if ($attempts !== $settings->max_attempts) {
            return;
        }

        RateLimiter::hit($key . ':locked', $settings->lockout_duration);

        if (! $settings->notify_on_lockout || blank($settings->notification_emails)) {
            return;
        }

        // Only a new lockout contributes to the panel's alert window.
        $lockouts = RateLimiter::hit($scope . ':lockouts', $settings->notification_time_frame);

        if ($lockouts !== $settings->notify_after_lockouts) {
            return;
        }

        try {
            Notification::route('mail', $settings->notification_emails)
                ->notify(new CheckpointAccountLockoutNotification([
                    'email' => $email,
                    'ip_address' => $ipAddress,
                    'user_agent' => request()->userAgent(),
                ]));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
