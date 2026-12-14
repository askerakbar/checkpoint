<?php

namespace AskerAkbar\Checkpoint\Auth;

use AskerAkbar\Checkpoint\Notifications\CheckpointAccountLockoutNotification;
use AskerAkbar\Checkpoint\Settings\CheckpointSettings;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class LoginProtection
{
    public function ensureNotLockedOut(string $component, string $method): void
    {
        $key = $this->loginKey() . ':locked';

        if (RateLimiter::tooManyAttempts($key, 1)) {
            throw new TooManyRequestsException($component, $method, request()->ip(), RateLimiter::availableIn($key));
        }
    }

    public function recordFailure(string $email): void
    {
        $settings = app(CheckpointSettings::class);
        $key = $this->loginKey();
        $attempts = RateLimiter::hit($key, $settings->lockout_duration);

        if ($attempts !== $settings->max_attempts) {
            return;
        }

        RateLimiter::hit($key . ':locked', $settings->lockout_duration);

        if (! $settings->notify_on_lockout || blank($settings->notification_emails)) {
            return;
        }

        // Only a new lockout contributes to the panel's alert window.
        $lockouts = RateLimiter::hit($this->panelScope() . ':lockouts', $settings->notification_time_frame);

        if ($lockouts !== $settings->notify_after_lockouts) {
            return;
        }

        try {
            Notification::route('mail', $settings->notification_emails)
                ->notify(new CheckpointAccountLockoutNotification([
                    'email' => $email,
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function loginKey(): string
    {
        return $this->panelScope() . ':login:' . hash('sha256', (string) request()->ip());
    }

    private function panelScope(): string
    {
        return 'checkpoint:' . Filament::getCurrentPanel()->getId();
    }
}
