<?php

namespace App\Filament\Resources\PrinterResource\Pages;

use App\Filament\Resources\PrinterResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePrinter extends CreateRecord
{
    protected static string $resource = PrinterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['category'] = 'printer';
        return $data;
    }
}
