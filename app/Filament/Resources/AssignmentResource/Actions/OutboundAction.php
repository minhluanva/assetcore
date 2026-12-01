<?php

namespace App\Filament\Resources\AssignmentResource\Actions;

use App\Filament\Support\AssignmentActionVisibility;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use App\Models\User;
use App\Models\Asset;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OutboundAction
{
    public static function make(string $category = \App\Models\HardwareType::CATEGORY_COMPUTER): Action
    {
        $allowDepartment = in_array($category, [
            \App\Models\HardwareType::CATEGORY_MONITOR,
            \App\Models\HardwareType::CATEGORY_TOOL,
        ], true);

        return Action::make('outbound')
            ->label(__('Outbound (Dispatch)'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('success')
            ->modalHeading($allowDepartment ? __('Dispatch Equipment') : __('Dispatch Asset to Employee'))
            ->modalDescription($allowDepartment
                ? __('Assign this equipment to an employee or a department / area, set its status to Active, and generate an Outbound Handover.')
                : __('This action will assign the asset to an employee, set it to Active, and create an Outbound Handover protocol.'))
            ->visible(fn (Assignment $record) => AssignmentActionVisibility::canOutbound($record))
            ->form([
                \Filament\Forms\Components\Radio::make('target_type')
                    ->label(__('Assign To'))
                    ->options([
                        'employee' => __('Employee'),
                        'department' => __('Department / Area'),
                    ])
                    ->default('employee')
                    ->inline()
                    ->live()
                    ->visible($allowDepartment),
                Select::make('factory_id')
                    ->label(__('Factory / Location'))
                    ->options(fn () => \App\Models\DeviceLocation::getSelectOptions())
                    ->default(fn (Assignment $record) => $record->asset?->factory_id)
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('employee_id')
                    ->label($allowDepartment ? __('Employee / Recipient Custodian') : __('Assign To Employee'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => static::searchEmployees($search))
                    ->getOptionLabelUsing(fn ($value): ?string => static::getEmployeeOptionLabel($value))
                    ->required(fn (\Filament\Forms\Get $get) => !$allowDepartment || ($get('target_type') ?? 'employee') === 'employee')
                    ->helperText($allowDepartment ? __('Required if assigning to a person; optional representative for department/area equipment.') : null),
                \Filament\Forms\Components\TextInput::make('assigned_department')
                    ->label(__('Department'))
                    ->placeholder(__('e.g., Carseat, Airbag, Office, MIC...'))
                    ->datalist(fn () => \App\Filament\Resources\AssetResource\Forms\CommonFormComponents::getDepartmentDatalistOptions())
                    ->visible(fn (\Filament\Forms\Get $get) => $allowDepartment && ($get('target_type') ?? 'employee') === 'department')
                    ->required(fn (\Filament\Forms\Get $get) => $allowDepartment && ($get('target_type') ?? 'employee') === 'department'),
                \Filament\Forms\Components\TextInput::make('assigned_location')
                    ->label(__('Area / Position / Line'))
                    ->placeholder(__('e.g., Line 1, QC Table, Meeting Room...'))
                    ->visible($allowDepartment),
                DatePicker::make('start_date')
                    ->label(__('Assignment Start Date'))
                    ->default(now())
                    ->required()
                    ->native(false)
                    ->displayFormat(__('date_format')),
                Textarea::make('reason')
                    ->label(__('Reason / Condition Notes'))
                    ->placeholder(__('e.g., New hire, Replacement, etc.'))
                    ->required()
                    ->columnSpanFull(),
            ])
            ->action(function (Assignment $record, array $data) {
                static::handleOutbound($record, $data);
            });
    }

    protected static function handleOutbound(Assignment $record, array $data)
    {
        DB::beginTransaction();

        try {
            $targetUser = !empty($data['employee_id'])
                ? User::where('manv', $data['employee_id'])->first()
                : null;

            if (!empty($data['employee_id']) && !$targetUser) {
                throw new \Exception('Target employee not found.');
            }

            $assignedDept = $data['assigned_department'] ?? ($targetUser?->department ?: null);
            $assignedLoc = $data['assigned_location'] ?? null;

            if (!$targetUser && empty($assignedDept) && empty($assignedLoc)) {
                throw new \Exception('Please select a target employee or department / area.');
            }

            // Update asset factory/area/department if specified
            if ($asset = $record->asset) {
                $assetUpdates = [];
                if (array_key_exists('factory_id', $data) && $data['factory_id'] !== null) {
                    $assetUpdates['factory_id'] = $data['factory_id'];
                }
                if (!empty($assignedDept)) {
                    $assetUpdates['department'] = $assignedDept;
                }
                if ($assignedLoc !== null) {
                    $assetUpdates['area'] = $assignedLoc;
                }
                if (!empty($assetUpdates)) {
                    $asset->update($assetUpdates);
                }
            }

            $holderLabel = $targetUser
                ? $targetUser->name
                : trim(($assignedDept ? "{$assignedDept}" : '') . ($assignedLoc ? " — {$assignedLoc}" : ''));
            $reason = $data['reason'] ?? __('No reason provided');

            $activeStatus = AssignmentStatus::findByEnglishName('Active');

            // 1. If there's an existing assignment that is a "dummy" warehouse assignment, end it
            if ($record->id !== null && !AssignmentActionVisibility::hasHolder($record)) {
                $record->update([
                    'end_date' => now(),
                ]);
            }

            // 2. Create the NEW active assignment
            $newAssignment = Assignment::create([
                'asset_id' => $record->asset_id,
                'employee_id' => $data['employee_id'] ?? null,
                'assigned_department' => $assignedDept,
                'assigned_location' => $assignedLoc,
                'assignment_status' => $activeStatus->id,
                'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                'remarks' => $reason,
            ]);

            // Sync Asset Status
            \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);

            // 3. Create Handover (Outbound) attached to the NEW assignment
            $handoverService = app(\App\Services\HandoverService::class);
            $handoverService->createHandover(
                $targetUser?->id,
                'Outbound',
                "Bàn giao từ kho IT cho {$holderLabel}. Lý do: {$reason}",
                [$newAssignment->id],
                null,
                auth()->id()
            );

            DB::commit();

            Notification::make()
                ->title(__('Asset Dispatched Successfully'))
                ->success()
                ->send();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Outbound Action Error: ' . $e->getMessage());
            Notification::make()
                ->title(__('Error processing Outbound'))
                ->danger()
                ->send();
            throw $e;
        }
    }
    protected static function searchEmployees(string $search): array
    {
        return User::searchByTerm($search)
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                $user->manv => static::formatEmployeeOption($user),
            ])
            ->toArray();
    }

    protected static function getEmployeeOptionLabel($value): ?string
    {
        if (! $value) {
            return null;
        }

        $user = User::query()->where('manv', (string) $value)->first();

        return $user ? static::formatEmployeeOption($user) : (string) $value;
    }

    protected static function formatEmployeeOption(User $user): string
    {
        $label = "{$user->name} - {$user->manv}";

        if ($user->department) {
            $label .= " ({$user->department})";
        }

        return $label;
    }
}