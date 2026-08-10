<?php

namespace App\Filament\Resources\ProjectorResource\Pages;

use App\Filament\Resources\ProjectorResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProjector extends CreateRecord
{
    protected static string $resource = ProjectorResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['category'] = 'projector';
        return $data;
    }
}
