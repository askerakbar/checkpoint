<?php

namespace AskerAkbar\Checkpoint\Pages;

use BackedEnum;
use AskerAkbar\Checkpoint\Settings\CheckpointSettings;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

if (! class_exists(Schema::class)) {
    return;
}

class FilamentV5CheckpointSettingsPage extends SettingsPage
{
    use HasCheckpointSettings;

    protected static ?string $slug = 'checkpoint/settings';

    protected static string $settings = CheckpointSettings::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->settingsFields(Grid::class, Section::class));
    }
}
