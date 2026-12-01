<?php

namespace App\Filament\Resources\AssignmentResource\Actions;

use App\Filament\Resources\AssignmentResource;
use App\Filament\Support\AssignmentActionVisibility;
use App\Helpers\StatusSynchronizationHelper;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Handover;

class TransferAction
{
    public static function make(string $category = \App\Models\HardwareType::CATEGORY_COMPUTER): Action
    {
        $allowDepartment = in_array($category, [
            \App\Models\HardwareType::CATEGORY_MONITOR,
            \App\Models\HardwareType::CATEGORY_TOOL,
        ], true);

        return Action::make('transfer')
            ->label(__('Transfer'))
            ->icon('heroicon-o-arrows-right-left')
            ->color('primary')
            ->visible(fn(Assignment $record) => AssignmentActionVisibility::canTransfer($record))
            ->form([
                Group::make()
                    ->schema([
                        ...static::getAssetSection(),
                        ...static::getEmployeeSection($allowDepartment),
                        ...static::getDatesSection(),
                    ]),
            ])
            ->requiresConfirmation()
            ->modalHeading(__('Transfer Asset'))
            ->modalDescription($allowDepartment
                ? __('Transfer this equipment to another employee, department/area, or factory. The previous assignment will be closed and a new Active assignment will be created.')
                : __('This will immediately transfer the asset to another employee. The current assignment will be set to Inactive and a new Active assignment will be created.'))
            ->modalSubmitActionLabel(__('Transfer'))
            ->action(function (Assignment $record, array $data) use ($category) {
                return static::handleTransfer($record, $data, $category);
            });
    }

    protected static function getAssetSection(): array
    {
        return [
            Hidden::make('asset_id')
                ->default(fn(Model $record): int => $record->asset_id)
                ->required(),

            TextInput::make('asset_display')
                ->label(__('Asset'))
                ->default(function (Model $record): string {
                    $asset = $record->asset;

                    // For software, only show brand
                    if ($asset->asset_type === 'software') {
                        $brand = $asset->model?->brand?->name ?? __('Unknown Brand');
                        return "{$asset->id} - {$brand}";
                    }

                    // For hardware/peripherals, show specifications
                    $specifications = $asset->hardware?->specifications ?? __('Unknown Specifications');
                    return "{$asset->id} - {$specifications}";
                })
                ->disabled()
                ->dehydrated(false),
        ];
    }

    protected static function getEmployeeSection(bool $allowDepartment = false): array
    {
        return [
            Hidden::make('from_employee_id')
                ->default(fn(Model $record): string => (string) ($record->employee_id ?? ''))
                ->dehydrated(),

            TextInput::make('from_employee_display')
                ->label(__('From Holder'))
                ->default(
                    fn(Model $record): string =>
                    $record->user
                    ? "{$record->user->manv} - {$record->user->name}"
                    : ($record->display_holder ?: (string) ($record->employee_id ?? __('Unknown')))
                )
                ->disabled()
                ->dehydrated(false),

            \Filament\Forms\Components\Radio::make('target_type')
                ->label(__('Transfer To'))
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
                ->default(fn (Model $record) => $record->asset?->factory_id)
                ->searchable()
                ->preload()
                ->nullable(),

            Select::make('employee_id')
                ->label($allowDepartment ? __('To Employee / Custodian') : __('To Employee'))
                ->placeholder(__('Select from registered employees'))
                // IMPORTANT: `assignments.employee_id` stores `users.manv` in this app.
                // Do NOT use `relationship()` here, or Filament may store the user's PK instead.
                ->searchable()
                ->getSearchResultsUsing(function (string $search): array {
                    $search = trim($search);

                    return User::searchByTerm($search)
                        ->get()
                        ->mapWithKeys(function (User $user): array {
                            // value MUST be `manv`
                            return [$user->manv => User::toSelectOption($user)];
                        })
                        ->toArray();
                })
                ->getOptionLabelUsing(function ($value): ?string {
                    if (!$value) {
                        return null;
                    }

                    $user = User::query()->where('manv', (string) $value)->first();
                    if (!$user) {
                        return (string) $value;
                    }

                    $label = "{$user->manv} - {$user->name}";
                    if ($user->department) {
                        $label .= " ({$user->department})";
                    }

                    return $label;
                })
                ->required(fn (\Filament\Forms\Get $get) => !$allowDepartment || ($get('target_type') ?? 'employee') === 'employee')
                ->helperText(__('Select the employee who will receive the asset')),

            TextInput::make('assigned_department')
                ->label(__('To Department'))
                ->placeholder(__('e.g., Carseat, Airbag, Office, MIC...'))
                ->datalist(fn () => \App\Filament\Resources\AssetResource\Forms\CommonFormComponents::getDepartmentDatalistOptions())
                ->visible(fn (\Filament\Forms\Get $get) => $allowDepartment && ($get('target_type') ?? 'employee') === 'department')
                ->required(fn (\Filament\Forms\Get $get) => $allowDepartment && ($get('target_type') ?? 'employee') === 'department'),

            TextInput::make('assigned_location')
                ->label(__('To Area / Position / Line'))
                ->placeholder(__('e.g., Line 1, QC Table, Meeting Room...'))
                ->visible($allowDepartment),
        ];
    }


    protected static function getDatesSection(): array
    {
        return [
            Hidden::make('old_start_date')
                ->default(
                    fn(Model $record): string =>
                    Carbon::parse($record->start_date)->format('Y-m-d')
                ),

            Hidden::make('old_end_date')
                ->default(
                    fn(Model $record): ?string =>
                    $record->end_date ? Carbon::parse($record->end_date)->format('Y-m-d') : null
                ),

            Group::make()
                ->schema([
                    Select::make('transfer_type')
                        ->label(__('Transfer Order Type'))
                        ->options([
                            'direct' => __('Direct Transfer (A -> B)'),
                            'indirect' => __('Via IT Warehouse (A -> Warehouse -> B)'),
                        ])
                        ->default('direct')
                        ->required()
                        ->columnSpanFull(),

                    DatePicker::make('start_date')
                        ->label(__('Start Date'))
                        ->native(false)
                        ->closeOnDateSelection()
                        ->required()
                        ->default(now()),

                    DatePicker::make('end_date')
                        ->label(__('End Date'))
                        ->native(false)
                        ->closeOnDateSelection()
                        ->minDate(fn($get) => $get('start_date'))
                        ->after('start_date'),

                    Textarea::make('reason')
                        ->label(__('Reason for Transfer'))
                        ->placeholder(__('e.g., Department change, Equipment upgrade, etc.'))
                        ->required()
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ];
    }

    protected static function handleTransfer(Assignment $record, array $data, string $category = \App\Models\HardwareType::CATEGORY_COMPUTER)
    {
        DB::beginTransaction();

        try {
            Log::info("Starting transfer process with data:", array_merge(
                $data,
                ['current_assignment_id' => $record->id]
            ));

            static::validateTransferData($data);

            $fromUser = $record->user;
            $targetUser = !empty($data['employee_id'])
                ? User::where('manv', $data['employee_id'])->first()
                : null;
            $assignedDept = $data['assigned_department'] ?? ($targetUser?->department ?: null);
            $assignedLoc = $data['assigned_location'] ?? null;

            $fromUserName = $fromUser ? $fromUser->name : ($record->display_holder ?? __('Unknown'));
            $toUserName = $targetUser
                ? $targetUser->name
                : (trim(($assignedDept ?? '') . ($assignedLoc ? " — {$assignedLoc}" : '')) ?: __('Unknown'));
            $reason = $data['reason'] ?? __('No reason provided');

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

            static::updateCurrentAssignment($record);
            $newAssignment = static::createNewAssignment(array_merge($data, [
                'assigned_department' => $assignedDept,
                'assigned_location' => $assignedLoc,
            ]));

            $handoverService = app(\App\Services\HandoverService::class);

            if ($data['transfer_type'] === 'direct') {
                // Tự động sinh 1 Biên bản Điều chuyển (Transfer)
                $handoverService->createHandover(
                    $targetUser ? $targetUser->id : null,
                    'Transfer',
                    "Điều chuyển trực tiếp từ {$fromUserName} sang {$toUserName}. Lý do: {$reason}",
                    [$newAssignment->id],
                    null,
                    $record->user ? $record->user->id : null
                );
            } else {
                // Gián tiếp qua kho IT
                // 1. Biên bản Thu hồi (Inbound)
                $handoverService->createHandover(
                    $record->user ? $record->user->id : null,
                    'Inbound',
                    "Thu hồi về kho IT1 từ {$fromUserName}. Lý do: {$reason}",
                    [$record->id],
                    null,
                    $record->user ? $record->user->id : null
                );

                // 2. Biên bản Bàn giao (Outbound)
                $handoverService->createHandover(
                    $targetUser ? $targetUser->id : null,
                    'Outbound',
                    "Bàn giao từ kho IT1 cho {$toUserName}. Lý do: {$reason}",
                    [$newAssignment->id],
                    null,
                    $record->user ? $record->user->id : null
                );
            }

            DB::commit();
            static::sendSuccessNotification();

            $targetResource = match ($category) {
                \App\Models\HardwareType::CATEGORY_MONITOR => \App\Filament\Resources\MonitorResource::class,
                \App\Models\HardwareType::CATEGORY_TOOL => \App\Filament\Resources\ToolResource::class,
                default => AssignmentResource::class,
            };

            return redirect()->to($targetResource::getUrl('index', panel: 'admin'));
        } catch (\Exception $e) {
            DB::rollBack();
            static::handleError($e);
            throw $e;
        }
    }

    protected static function validateTransferData(array $data): void
    {
        // if (empty($data['employee_id'])) {
        //     throw new \InvalidArgumentException('Target employee must be specified');
        // }

        // if (empty($data['start_date'])) {
        //     throw new \InvalidArgumentException('Start date must be specified');
        // }
    }

    protected static function updateCurrentAssignment(Assignment $record): void
    {
        $inactiveStatus = AssignmentStatus::findByEnglishName('Inactive');

        $record->update([
            'assignment_status' => $inactiveStatus->id,
            'end_date' => now(),
        ]);

        Log::info("Updated current assignment status to Inactive", [
            'assignment_id' => $record->id,
            'status' => $inactiveStatus->assignment_status
        ]);
    }

    protected static function createNewAssignment(array $data): Assignment
    {
        $activeStatus = AssignmentStatus::findByEnglishName('Active');

        $assignment = Assignment::create([
            'asset_id' => $data['asset_id'],
            'employee_id' => $data['employee_id'] ?? null,
            'assigned_department' => $data['assigned_department'] ?? null,
            'assigned_location' => $data['assigned_location'] ?? null,
            'assignment_status' => $activeStatus->id,
            'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
            'end_date' => isset($data['end_date'])
                ? Carbon::parse($data['end_date'])->format('Y-m-d')
                : null,
            'remarks' => $data['reason'] ?? null,
        ]);

        // Sync Asset Status with Assignment Status for the new assignment
        StatusSynchronizationHelper::syncAssetStatusFromAssignment($assignment);

        Log::info("Created new active assignment", [
            'to_employee' => $data['employee_id'],
            'start_date' => $data['start_date'],
        ]);

        return $assignment;
    }

    protected static function sendSuccessNotification(): void
    {
        Notification::make()
            ->title(__('Transfer Completed'))
            ->body(__('The asset has been successfully transferred. The previous assignment is now Inactive and the new assignment is Active.'))
            ->success()
            ->send();
    }

    protected static function handleError(\Exception $e): void
    {
        Log::error("Error in Transfer action: " . $e->getMessage(), [
            'exception' => $e,
            'trace' => $e->getTraceAsString()
        ]);

        Notification::make()
            ->title(__('Error Transferring Asset'))
            ->body(__('An error occurred while processing the transfer. Please try again or contact support.'))
            ->danger()
            ->persistent()
            ->send();
    }
}
