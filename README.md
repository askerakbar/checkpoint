<img src="https://raw.githubusercontent.com/askerakbar/checkpoint/main/demo/asker-akbar-checkpoint.jpg" width="100%"/>

# Checkpoint

Protect Filament panels with configurable failed-login limits, timed lockouts, and optional admin email alerts while preserving Filament 5’s native login and MFA.

## Installation

Checkpoint 0.2.0 supports **Filament 3.3+ and Filament 5.12+**. Use the PHP and Laravel versions required by your Filament installation. [Release notes](https://github.com/askerakbar/checkpoint/releases/tag/0.2.0)

```bash
composer require "askerakbar/checkpoint:^0.2"
```

Publish the Spatie settings table migration if the application does not already have it. Then publish and run the Checkpoint settings migration.

```bash
php artisan vendor:publish --provider="Spatie\LaravelSettings\LaravelSettingsServiceProvider" --tag=migrations
php artisan vendor:publish --tag=checkpoint-migrations
php artisan migrate
```

Register `CheckpointPlugin::make()` in the panel provider's existing `panel()` method. Call `->login()` before adding the plugin.

```php
use AskerAkbar\Checkpoint\CheckpointPlugin;
use Filament\Panel;

public function panel(Panel $panel): Panel
{
    return $panel
        // Keep the existing panel configuration here.
        ->login()
        ->plugins([
            CheckpointPlugin::make(),
        ]);
}
```

Define the `manage-checkpoint-settings` gate in your application's service provider and connect it to your existing roles or permissions. Laravel denies access to the settings page and saves until this gate grants access. The login limiter works independently of access to the settings page.

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

Gate::define('manage-checkpoint-settings', fn (User $user): bool =>
    $user->can('manage-panel-security')
);
```

In this example, `manage-panel-security` is an ability defined by the host application.

## Filament v5 authentication

Checkpoint integrates with Filament's standard password login. Filament still handles credentials, sessions, and MFA, including its own challenge and rate limits. Checkpoint applies its failed-sign-in policy to the password stage.

Panels with a custom sign-in route or no password login keep that configuration. A custom Filament password login page can opt in by extending `AskerAkbar\Checkpoint\Pages\Auth\FilamentV5Login`. If you upgrade an existing panel to v5, keep the settings migrations and the `manage-checkpoint-settings` gate.

## Lockouts and alerts

- Checkpoint counts failed sign-ins from each IP address within each panel. The defaults are three failures in 120 seconds and a new 120-second lockout after the third failure.
- With alerts enabled, the default is one email when five new lockouts occur within a 300-second window for the panel. The email includes the attempted email address, IP address, and user agent of the lockout that reached the threshold.
- Checkpoint settings are shared across registered panels. Use a shared Laravel cache store when the application serves requests from more than one instance. Configure the application's mail transport before enabling alerts.
- Publish translation files with `php artisan vendor:publish --tag=checkpoint-translations` if you need custom labels.

## Upgrade from 0.1.x

Upgrade with the Composer command above. The release uses the existing settings and migrations. Keep the `manage-checkpoint-settings` gate. On Filament v5 panels that use the standard password login, call `->login()` before registering Checkpoint.

## Upgrade from 0.0.2

Keep the existing settings and migrations. Define the `manage-checkpoint-settings` gate before deploying if administrators need access to the Checkpoint settings page. Review the alert threshold because the window now counts distinct lockouts across the panel. If the settings migrations were never installed, follow the publishing steps above.

## Consumer verification

From a disposable Laravel application with either supported Filament version, register Checkpoint on a panel with ID and path `admin` and publish both migrations as described above. Use SQLite in the Laravel PHPUnit configuration and a test user model that can access the panel. Run this suite from the application root.

```bash
vendor/bin/phpunit /path/to/checkpoint/tests/Fixtures/CheckpointConsumer.php
```

For the v5 MFA suite, configure Filament's native app authentication provider and a test user model that implements `HasAppAuthentication` with a persisted secret.

```bash
vendor/bin/phpunit /path/to/checkpoint/tests/Fixtures/CheckpointV5Consumer.php
```

Both suites use synthetic accounts and refresh the test database. The common suite fakes email notifications.

## Contribute / Report a bug / Security Vulnerabilities
If you would like to contriubte, please feel free to submit pull requests or open issues.

## License

The MIT License (MIT). Please see [License File](License.md) for more information.
