<?php

namespace AskerAkbar\Checkpoint;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class CheckpointServiceProvider extends PackageServiceProvider
{
    public static string $name = 'checkpoint';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasMigration('2024_10_03_140231_create_checkpoint_settings')
            ->hasTranslations()
            ->hasViews();
    }
}
