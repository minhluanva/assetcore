<?php

namespace App\Filament\Support;

use App\Models\DeviceLocation;
use App\Models\NetworkInfrastructure;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class InfrastructureFactoryHelper
{
    public static function getLocationFormField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('location_id')
            ->label(__('Factory / Location'))
            ->options(fn () => DeviceLocation::getSelectOptions())
            ->searchable()
            ->preload()
            ->nullable()
            ->placeholder(__('Select Factory / Location'));
    }

    public static function getLocationColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('location.name')
            ->label(__('Factory'))
            ->badge()
            ->color(fn (?string $state): string => match (true) {
                empty($state) => 'gray',
                str_contains(strtolower($state), 'factory 1') || str_contains(strtolower($state), 'xưởng 1') => 'info',
                str_contains(strtolower($state), 'factory 2') || str_contains(strtolower($state), 'xưởng 2') => 'warning',
                default => 'success',
            })
            ->placeholder(__('Unassigned'))
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: false);
    }

    public static function getLocationFilter(): Tables\Filters\SelectFilter
    {
        return Tables\Filters\SelectFilter::make('location_id')
            ->label(__('Factory / Location'))
            ->indicator(__('Factory'))
            ->options(fn () => DeviceLocation::getSelectOptions() + ['__unassigned__' => __('Unassigned Factory')])
            ->searchable()
            ->preload()
            ->query(function (Builder $query, array $data): Builder {
                $val = $data['value'] ?? null;
                if (empty($val)) {
                    return $query;
                }
                if ($val === '__unassigned__') {
                    return $query->whereNull('location_id');
                }
                return $query->where('location_id', (int) $val);
            });
    }

    public static function getMoveToFactoryBulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('move_to_factory')
            ->label(__('Move to Factory'))
            ->icon('heroicon-o-building-office-2')
            ->color('primary')
            ->deselectRecordsAfterCompletion()
            ->form([
                Forms\Components\Select::make('location_id')
                    ->label(__('Destination Factory / Location'))
                    ->options(fn () => DeviceLocation::getSelectOptions())
                    ->searchable()
                    ->preload()
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): void {
                $ids = $records->pluck('id')->filter()->values()->all();
                if (empty($ids)) {
                    return;
                }

                $locationId = (int) $data['location_id'];
                $locationName = DeviceLocation::find($locationId)?->name ?? (string) $locationId;

                NetworkInfrastructure::whereIn('id', $ids)->update([
                    'location_id' => $locationId,
                    'updated_at' => now(),
                ]);

                Notification::make()
                    ->title(__('Moved to :factory', ['factory' => $locationName]))
                    ->body(__('Updated factory for :count selected devices.', ['count' => count($ids)]))
                    ->success()
                    ->send();
            });
    }

    public static function resolveLocationIdByName(?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        return DeviceLocation::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->value('id');
    }
}
