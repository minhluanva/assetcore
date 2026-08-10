<?php

namespace App\Filament\Resources\ProjectorResource\Pages;

use App\Filament\Resources\ProjectorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProjector extends EditRecord
{
    protected static string $resource = ProjectorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
