<?php

namespace AskerAkbar\Checkpoint\Pages;

use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Pages\SettingsPage;

class CheckpointSettingsPage extends SettingsPage
{
    use HasCheckpointSettings;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    public function form(Form $form): Form
    {
        return $form->schema($this->settingsFields(Grid::class, Section::class));
    }
}
