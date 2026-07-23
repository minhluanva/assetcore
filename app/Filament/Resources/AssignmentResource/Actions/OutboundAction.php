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
    public static function make(): Action
    {
        return Action::make('outbound')
            ->label(__('Outbound (Dispatch)'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('success')
            ->modalHeading(__('Dispatch Asset to Employee'))
            ->modalDescription(__('This action will assign the asset to an employee, set it to Active, and create an Outbound Handover protocol.'))
            ->visible(fn (Assignment $record) => AssignmentActionVisibility::canOutbound($record))
            ->form([
                Select::make('employee_id')
                    ->label(__('Assign To Employee'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => static::searchEmployees($search))
                    ->getOptionLabelUsing(fn ($value): ?string => static::getEmployeeOptionLabel($value))
                    ->required(),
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
            $targetUser = User::where('manv', $data['employee_id'])->first();
            if (!$targetUser) {
                throw new \Exception('Target employee not found.');
            }

            $toUserName = $targetUser->name;
            $reason = $data['reason'] ?? __('No reason provided');

            $activeStatus = AssignmentStatus::findByEnglishName('Active');

            // 1. If there's an existing assignment that is a "dummy" warehouse assignment, end it
            if ($record->id !== null && empty($record->employee_id)) {
                $record->update([
                    'end_date' => now(),
                ]);
            }

            // 2. Create the NEW active assignment for the employee
            $newAssignment = Assignment::create([
                'asset_id' => $record->asset_id,
                'employee_id' => $data['employee_id'],
                'assignment_status' => $activeStatus->id,
                'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                'remarks' => $reason,
            ]);

            // Sync Asset Status
            \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);

            // 3. Create Handover (Outbound) attached to the NEW assignment
            // Transferor = Admin, Recipient = Employee
            $handoverService = app(\App\Services\HandoverService::class);
            $handoverService->createHandover(
                $targetUser->id, // Recipient is Employee
                'Outbound',
                "Bàn giao từ kho IT cho {$toUserName}. Lý do: {$reason}",
                [$newAssignment->id],
                null,
                auth()->id() // Transferor = The Admin who is dispatching it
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
        $search = trim($search);

        return User::query()
            ->where(function ($query) use ($search) {
                $terms = preg_split('/\s+/', $search) ?: [];

                foreach ($terms as $term) {
                    $term = trim($term);

                    if ($term === '') {
                        continue;
                    }

                    $query->where(function ($q) use ($term) {
                        $q->where('manv', 'like', "%{$term}%")
                            ->orWhere('name', 'like', "%{$term}%")
                            ->orWhere('department', 'like', "%{$term}%");
                    });
                }
            })
            ->limit(50)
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