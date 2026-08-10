<?php

namespace App\Filament\Resources\CameraResource\Pages;

use App\Filament\Resources\CameraResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCamera extends CreateRecord
{
    protected static string $resource = CameraResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['category'] = 'camera';
        return $data;
    }
}
