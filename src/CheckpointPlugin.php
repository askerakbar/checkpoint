<?php

namespace AskerAkbar\Checkpoint;

use AskerAkbar\Checkpoint\Pages\Auth\FilamentV5Login;
use AskerAkbar\Checkpoint\Pages\Auth\Login;
use AskerAkbar\Checkpoint\Pages\CheckpointSettingsPage;
use AskerAkbar\Checkpoint\Pages\FilamentV5CheckpointSettingsPage;
use Filament\Auth\Pages\Login as NativeV5Login;
use Filament\Contracts\Plugin;
use Filament\Panel;

class CheckpointPlugin implements Plugin
{
    private $login = Login::class;

    private array $pages = [
        CheckpointSettingsPage::class,
    ];

    protected ?string $panelName = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'checkpoint';
    }

    public function register(Panel $panel): void
    {
        if (! class_exists(NativeV5Login::class)) {
            $panel->pages($this->pages)->login($this->login);

            return;
        }

        $panel->pages([FilamentV5CheckpointSettingsPage::class]);

        if ($panel->getLoginRouteAction() === NativeV5Login::class) {
            $panel->login(FilamentV5Login::class);
        }
    }

    public function boot(Panel $panel): void {}

    public static function get(): Plugin
    {
        return filament(app(static::class)->getId());
    }


}
