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
        $excludedStatusIds = AssignmentStatus::whereIn('assignment_status', [
            'Active',
            'Pending Approval',
            'Pending Return',
            'In Transfer',
            'Transferred'
        ])->pluck('id')->toArray();

        $currentDate = now();

        $availableAssets = Asset::whereNotIn('id', function ($query) use ($excludedStatusIds, $currentDate) {
            $query->select('asset_id')
                ->from('assignments')
                ->whereIn('assignment_status', $excludedStatusIds)
                ->where('start_date', '<=', $currentDate)
                ->where(function ($q) use ($currentDate) {
                    $q->whereNull('end_date')
                        ->orWhere('end_date', '>=', $currentDate);
                });
        })->get();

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
                            ->options($availableAssets->mapWithKeys(function ($asset) {
                                $code = $asset->Asset_Code ?? __('No Tag');
                                $name = $asset->asset ?? '';
                                
                                $label = $code;
                                if ($name) {
                                    $label .= " - " . $name;
                                }
                                
                                return [$asset->id => $label];
                            })->toArray())
                            ->multiple()
                            ->required()
                            ->searchable()
                            ->preload()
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
}
