<?php

namespace AskerAkbar\Checkpoint\Pages;

use BackedEnum;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FilamentV5CheckpointSettingsPage extends SettingsPage
{
    use HasCheckpointSettings;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->settingsFields(Grid::class, Section::class));
    }
}
