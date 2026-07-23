<?php

namespace App\Filament\Resources\AssignmentResource\Forms;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Section;
use App\Models\Asset;
use App\Models\AssignmentStatus;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AssignmentForm
{
    public static function make(Form $form): Form
    {
        return $form
            ->schema([
                static::getAssetAssignmentSection(),
                static::getAssignmentPeriodSection(),
            ])
            ->columns(['lg' => 3])
            ->inlineLabel();
    }

    protected static function getAssetAssignmentSection(): Group
    {

        return Group::make()
            ->schema([
                Section::make(__('Asset Assignment Details'))
                    ->description(__('Manage asset assignments to employees'))
                    ->compact()
                    ->schema([
                        Select::make('asset_status')
                            ->label(__('Asset Status'))
                            ->options(\App\Models\AssetStatus::pluck('asset_status', 'id'))
                            ->required()
                            ->inlineLabel(),

                        Select::make('asset_id')
                            ->label(__('Assets'))
                            ->placeholder(__('Search assets'))
                            ->multiple()
                            ->required()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => static::searchAvailableAssets($search))
                            ->getOptionLabelsUsing(fn (array $values): array => static::getAssetOptionLabels($values))
                            ->inlineLabel(),

                            Select::make('manv')
                            ->label(__('User'))
                            ->placeholder(__('Search by Mã NV, name or department'))
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) {
                                return User::query()
                                    ->where(function ($query) use ($search) {
                                        $searchTerms = explode(' ', $search);

                                        foreach ($searchTerms as $term) {
                                            $query->where(function ($query) use ($term) {
                                                $query->where('manv', 'like', "%{$term}%")
                                                    ->orWhere('name', 'like', "%{$term}%")
                                                    ->orWhere('department', 'like', "%{$term}%");
                                            });
                                        }
                                    })
                                    ->limit(50)
                                    ->get()
                                    ->filter() // Remove any null values
                                    ->mapWithKeys(function ($user) {
                                        $label = "{$user->manv} - {$user->name}";
                                        if ($user->department) {
                                            $label .= " ({$user->department})";
                                        }
                                        return [$user->manv => $label];
                                    })
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(function ($value) {
                                // Add more robust error checking
                                $user = \App\Models\User::where('manv', $value)->first();
                                if ($user) {
                                    $label = "{$user->manv} - {$user->name}";
                                    if ($user->department) {
                                        $label .= " ({$user->department})";
                                    }
                                    return $label;
                                }
                                return null;
                            })
                            ->required()
                            ->inlineLabel(),

                    ])->columns(2)
            ])
            ->columnSpanFull();
    }

    protected static function getAssignmentPeriodSection(): Group
    {
        return Group::make()
            ->schema([
                Section::make(__('Assignment Period'))
                    ->description(__('Specify the duration of the asset assignment'))
                    ->compact()
                    ->schema([
                        Grid::make(1)
                            ->schema([
                                DatePicker::make('start_date')
                                    ->label(__('Receive Date'))
                                    ->placeholder(__('Select receive date'))
                                    ->native(false)
                                    ->displayFormat(__('date_format'))
                                    ->default(Carbon::now())
                                    ->closeOnDateSelection()
                                    ->required()
                                    ->inlineLabel(),
                                DatePicker::make('end_date')
                                    ->label(__('Return Date'))
                                    ->placeholder(__('Select return date'))
                                    ->native(false)
                                    ->displayFormat(__('date_format'))
                                    ->closeOnDateSelection()
                                    ->minDate(fn($get) => $get('start_date'))
                                    ->inlineLabel(),
                            ])->columns(2),
                    ]),
            ])
            ->columnSpanFull();
    }
    protected static function availableAssetsQuery(): Builder
    {
        $excludedStatusIds = AssignmentStatus::whereIn('assignment_status', [
            'Active',
            'Pending Approval',
            'Pending Return',
            'In Transfer',
            'Transferred',
        ])->pluck('id')->toArray();

        $currentDate = now();

        return Asset::query()
            ->whereNotIn('id', function ($query) use ($excludedStatusIds, $currentDate) {
                $query->select('asset_id')
                    ->from('assignments')
                    ->whereIn('assignment_status', $excludedStatusIds)
                    ->where('start_date', '<=', $currentDate)
                    ->where(function ($q) use ($currentDate) {
                        $q->whereNull('end_date')
                            ->orWhere('end_date', '>=', $currentDate);
                    });
            });
    }

    protected static function searchAvailableAssets(string $search): array
    {
        $search = trim($search);

        return static::availableAssetsQuery()
            ->where(function (Builder $query) use ($search) {
                $query->where('Asset_Code', 'like', "%{$search}%")
                    ->orWhere('asset', 'like', "%{$search}%");
            })
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Asset $asset): array => [
                $asset->id => static::formatAssetOption($asset),
            ])
            ->toArray();
    }

    protected static function getAssetOptionLabels(array $values): array
    {
        return Asset::query()
            ->whereIn('id', $values)
            ->get()
            ->mapWithKeys(fn (Asset $asset): array => [
                $asset->id => static::formatAssetOption($asset),
            ])
            ->toArray();
    }

    protected static function formatAssetOption(Asset $asset): string
    {
        $label = $asset->Asset_Code ?? __('No Tag');

        if ($asset->asset) {
            $label .= " - {$asset->asset}";
        }

        return $label;
    }
}