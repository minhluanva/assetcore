<?php

namespace App\Livewire\Reports\MonthlyOutbound;

use App\Models\Assignment;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Support\Contracts\TranslatableContentDriver;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class AssetsTable extends Component implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public ?string $month = null;
    public ?string $userId = null;
    public ?string $department = null;

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getQuery())
            ->columns([
                TextColumn::make('asset.asset_type')
                    ->label(__('Asset Type'))
                    ->formatStateUsing(fn ($state) => ucfirst($state))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.model.brand.name')
                    ->label(__('Brand'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.model.name')
                    ->label(__('Model'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.hardware.IS_Code')
                    ->label(__('Serial Number'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.hardware.mac_address')
                    ->label(__('MAC Address'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.hardware.specifications')
                    ->label(__('Specifications'))
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->asset->hardware->specifications ?? __('N/A'))
                    ->searchable(),

                TextColumn::make('user.manv')
                    ->label(__('Emp ID'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(__('User Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.department')
                    ->label(__('Department'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('status.assignment_status')
                    ->label(__('Status'))
                    ->badge()
                    ->color('success')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('start_date')
                    ->label(__('Assigned Date'))
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('start_date', 'desc');
            // ->poll('30s');
    }

    public function makeFilamentTranslatableContentDriver(): ?TranslatableContentDriver
    {
        return null;
    }

    protected function getQuery(): Builder
    {
        $month = is_string($this->month) ? trim($this->month) : null;
        if (! $month || ! preg_match('/^\d{1,2}\/\d{4}$/', $month)) {
            return Assignment::query()->whereRaw('1 = 0');
        }

        // Lọc theo đúng format MM/YYYY giống dropdown (DATE_FORMAT(start_date, '%m/%Y'))
        $query = Assignment::query()
            ->with(['asset.model.brand', 'asset.hardware', 'user', 'status'])
            ->whereRaw("DATE_FORMAT(start_date, '%m/%Y') = ?", [$month]);

        if ($this->userId) {
            $user = \App\Models\User::find($this->userId);
            if ($user) {
                $query->where('employee_id', $user->manv);
            }
        }

        if ($this->department) {
            $query->whereHas('user', function ($q) {
                $q->where('department', $this->department);
            });
        }

        return $query;
    }

    public function render()
    {
        return view('livewire.reports.monthly-outbound.assets-table');
    }
}

