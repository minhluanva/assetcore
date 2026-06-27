<?php

namespace App\Filament\Support;

use App\Filament\Resources\AssetResource;
use App\Filament\Resources\AssignmentResource;
use Filament\GlobalSearch\Contracts\GlobalSearchProvider;
use Filament\GlobalSearch\GlobalSearchResults;

class AssignmentGlobalSearchProvider implements GlobalSearchProvider
{
    public function getResults(string $query): ?GlobalSearchResults
    {
        if (! AssetResource::canGloballySearch()) {
            return null;
        }

        $resourceResults = AssetResource::getGlobalSearchResults($query);

        if (! $resourceResults->count()) {
            return null;
        }

        return GlobalSearchResults::make()
            ->category(AssignmentResource::getPluralModelLabel(), $resourceResults);
    }
}
