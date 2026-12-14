<?php

namespace AskerAkbar\Checkpoint\Pages;

use AskerAkbar\Checkpoint\Settings\CheckpointSettings;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Schema;

if (class_exists(Schema::class)) {
    return;
}

class CheckpointSettingsPage extends SettingsPage
{
    use HasCheckpointSettings;

    protected static ?string $slug = 'checkpoint/settings';

    protected static string $settings = CheckpointSettings::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    public function form(Form $form): Form
    {
        return $form->schema($this->settingsFields(Grid::class, Section::class));
    }
}
