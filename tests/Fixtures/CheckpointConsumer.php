<?php

use App\Models\User;
use AskerAkbar\Checkpoint\Pages\Auth\Login;
use AskerAkbar\Checkpoint\Pages\Auth\FilamentV5Login;
use AskerAkbar\Checkpoint\Notifications\CheckpointAccountLockoutNotification;
use AskerAkbar\Checkpoint\Pages\CheckpointSettingsPage;
use AskerAkbar\Checkpoint\Pages\FilamentV5CheckpointSettingsPage;
use Filament\Schemas\Schema;
use AskerAkbar\Checkpoint\Settings\CheckpointSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

final class CheckpointConsumer extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $settings = app(CheckpointSettings::class);
        $settings->max_attempts = 2;
        $settings->lockout_duration = 10;
        $settings->notify_on_lockout = true;
        $settings->notification_emails = 'alerts@example.test';
        $settings->notify_after_lockouts = 2;
        $settings->notification_time_frame = 60;
        $settings->save();
    }

    public function test_registered_login_page_accepts_valid_credentials(): void
    {
        $expectedPage = class_exists(Schema::class) ? FilamentV5Login::class : Login::class;
        $this->assertSame($expectedPage, Filament::getCurrentPanel()->getLoginRouteAction());
        $this->get('/admin/login')->assertOk()->assertSeeLivewire($expectedPage);
        $user = User::factory()->create(['password' => 'fixture-password']);

        $this->attempt($user->email, 'fixture-password')->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_failures_trigger_one_lockout_and_login_works_after_expiry(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => 'fixture-password']);

        $this->attempt($user->email, 'wrong')->assertHasErrors('data.email');
        $this->travel(8)->seconds();
        $this->attempt($user->email, 'wrong')->assertHasErrors('data.email');
        $this->travel(3)->seconds();
        $this->attempt($user->email, 'fixture-password')->assertHasNoErrors();
        $this->assertGuest();
        Notification::assertNothingSent();

        $this->travel(8)->seconds();
        $this->attempt($user->email, 'fixture-password')->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_settings_require_permission_for_page_access_and_saving(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/admin/checkpoint/settings')->assertForbidden();

        $allowed = true;
        Gate::define('manage-checkpoint-settings', function () use (&$allowed): bool {
            return $allowed;
        });

        $this->get('/admin/checkpoint/settings')->assertOk();
        $pageClass = class_exists(Schema::class) ? FilamentV5CheckpointSettingsPage::class : CheckpointSettingsPage::class;
        $page = Livewire::test($pageClass)
            ->set('data.max_attempts', 4)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(4, app(CheckpointSettings::class)->refresh()->max_attempts);
        $allowed = false;
        $page->call('save')->assertForbidden();
    }

    public function test_alert_counts_distinct_lockouts_and_contains_only_alert_metadata(): void
    {
        Notification::fake();
        $email = 'login@example.test';

        $this->attempt($email, 'wrong')->assertHasErrors('data.email');
        $this->attempt($email, 'wrong')->assertHasErrors('data.email');
        $this->attempt($email, 'wrong')->assertHasNoErrors();
        Notification::assertNothingSent();

        $this->travel(11)->seconds();
        $this->attempt($email, 'wrong')->assertHasErrors('data.email');
        $this->attempt($email, 'sentinel-password-not-in-alert')->assertHasErrors('data.email');
        $this->attempt($email, 'wrong')->assertHasNoErrors();

        Notification::assertSentOnDemand(CheckpointAccountLockoutNotification::class,
            function (CheckpointAccountLockoutNotification $alert, array $channels, $recipient) use ($email): bool {
                $this->assertSame(['mail'], $channels);
                $this->assertSame('alerts@example.test', $recipient->routeNotificationFor('mail'));
                $this->assertStringContainsString($email, implode('\n', $alert->toMail($recipient)->introLines));
                $this->assertStringNotContainsString('sentinel-password-not-in-alert', serialize($alert));

                return true;
            });
        Notification::assertSentOnDemandTimes(CheckpointAccountLockoutNotification::class, 1);
    }

    public function test_mail_failure_keeps_the_lockout_and_does_not_fail_the_login_page(): void
    {
        $settings = app(CheckpointSettings::class);
        $settings->notify_after_lockouts = 1;
        $settings->save();

        Notification::shouldReceive('send')->once()
            ->withArgs(fn ($recipient, $alert): bool =>
                $recipient->routeNotificationFor('mail') === 'alerts@example.test'
                && $alert instanceof CheckpointAccountLockoutNotification
            )
            ->andThrow(new RuntimeException('Synthetic mail transport failure'));

        $user = User::factory()->create(['password' => 'fixture-password']);
        $this->attempt($user->email, 'wrong')->assertHasErrors('data.email');
        $this->attempt($user->email, 'wrong')->assertHasErrors('data.email');
        $this->attempt($user->email, 'fixture-password')->assertHasNoErrors();
        $this->assertGuest();
    }

    private function attempt(string $email, string $password)
    {
        return Livewire::test(Filament::getCurrentPanel()->getLoginRouteAction())
            ->set('data.email', $email)
            ->set('data.password', $password)
            ->call('authenticate');
    }
}
