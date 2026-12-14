<?php

use App\Models\User;
use AskerAkbar\Checkpoint\Auth\LoginProtection;
use AskerAkbar\Checkpoint\CheckpointPlugin;
use AskerAkbar\Checkpoint\Pages\Auth\FilamentV5Login;
use AskerAkbar\Checkpoint\Settings\CheckpointSettings;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login as NativeLogin;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Livewire\Livewire;

final class CheckpointV5Consumer extends TestCase
{
    use RefreshDatabase;

    public function test_native_authenticator_app_challenge_is_required_and_accepts_a_valid_code(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertSame(FilamentV5Login::class, Filament::getCurrentPanel()->getLoginRouteAction());
        $this->assertSame(NativeLogin::class, (new ReflectionMethod(FilamentV5Login::class, 'authenticate'))->getDeclaringClass()->getName());

        $settings = app(CheckpointSettings::class);
        $settings->max_attempts = 1;
        $settings->save();

        $appAuthentication = AppAuthentication::make();
        $user = User::factory()->create(['password' => 'fixture-password']);
        $user->saveAppAuthenticationSecret($appAuthentication->generateSecret());

        $login = Livewire::test(FilamentV5Login::class)
            ->set('data.email', $user->email)
            ->set('data.password', 'fixture-password')
            ->call('authenticate')
            ->assertNoRedirect();

        $this->assertGuest();
        $this->assertNotEmpty($login->get('userUndertakingMultiFactorAuthentication'));

        $codePath = 'data.multiFactor.' . $appAuthentication->getId() . '.code';
        $login->set($codePath, 'invalid')->call('authenticate')->assertHasErrors($codePath);
        $this->assertGuest();

        // An invalid MFA code does not start a password lockout.
        app(LoginProtection::class)->ensureNotLockedOut(FilamentV5Login::class, 'authenticate');

        // A pending native challenge keeps its own limits when the IP is locked for passwords.
        app(LoginProtection::class)->recordFailure('other@example.test');
        $login->set($codePath, $appAuthentication->getCurrentCode($user))
            ->call('authenticate')
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_respects_custom_and_disabled_login_routes(): void
    {
        $customLogin = static fn () => 'Custom sign-in';
        $custom = Panel::make()->id('custom')->login($customLogin)->plugin(CheckpointPlugin::make());
        $disabled = Panel::make()->id('disabled')->plugin(CheckpointPlugin::make());

        $this->assertSame($customLogin, $custom->getLoginRouteAction());
        $this->assertFalse($disabled->hasLogin());
    }
}
