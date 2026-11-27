<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Models\Asset;
use App\Models\HardwareType;
use App\Models\SoftwareType;
use App\Models\LicenseType;
use App\Models\PeripheralType;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;
use Filament\Infolists\Components\Group;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Enums\FontWeight;

class ViewAsset extends ViewRecord
{
    protected static string $resource = AssetResource::class;

    protected static string $view = 'filament.resources.asset-resource.pages.view-asset';

    public ?string $activeTab = 'assignments';

    protected $queryString = [
        'activeTab',
    ];

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print_qr_label')
                ->label(__('Print QR Label'))
                ->icon('heroicon-o-qr-code')
                ->color('info')
                ->url(fn () => route('assets.print-qr-labels', ['ids' => $this->record->id]))
                ->openUrlInNewTab(),
            Actions\EditAction::make()
                ->url(fn() => static::getResource()::getUrl('edit', [
                    'record' => $this->record,
                    'back_to' => request()->query('back_to'),
                ])),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Group::make()
                    ->schema([
                        Section::make('Asset Details')
                            ->schema([
                                TextEntry::make('Asset_Code')
                                    ->label(__('Asset Code'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel(),
                                TextEntry::make('asset_type')
                                    ->label(__('Asset Type'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }

                                        return $state;
                                    }),
                                TextEntry::make('asset_status')
                                    ->label(__('Asset Status'))
                                    ->getStateUsing(function ($record) {
                                        return optional($record->assetStatus)->asset_status ?? 'N/A';
                                    })
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->badge()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }

                                        return $state;
                                    }),
                                TextEntry::make('cost_code')
                                    ->label(__('Cost Code'))
                                    ->getStateUsing(function ($record) {
                                        return $record->costCode?->name ?? 'N/A';
                                    })
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }

                                        return $state;
                                    }),
                            ])
                            ->columns(2),


                        Section::make('Hardware Details')
                            ->schema([
                                TextEntry::make('hardware_type')
                                    ->label('Hardware Type')
                                    ->getStateUsing(function ($record): string {
                                        $hardware = $record->hardware;
                                        $hardwareType = HardwareType::find($hardware->hardware_type ?? null);
                                        return $hardwareType ? $hardwareType->hardware_type : 'N/A';
                                    })
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('hardware.IS_Code')
                                    ->label('IS Code')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('hardware.specifications')
                                    ->label(__('Cấu hình & Ghi chú (RAM, SSD, VGA...)'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel(),
                                TextEntry::make('hardware.cpu')
                                    ->label('CPU')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->hidden(fn($state) => empty($state))
                                    ->inlineLabel(),
                                TextEntry::make('hardware.ram')
                                    ->label('RAM')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->hidden(fn($state) => empty($state))
                                    ->inlineLabel(),
                                TextEntry::make('hardware.storage_type')
                                    ->label(__('Storage Type'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->hidden(fn($state) => empty($state))
                                    ->inlineLabel(),
                                TextEntry::make('hardware.storage_capacity')
                                    ->label(__('Storage Capacity'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->hidden(fn($state) => empty($state))
                                    ->inlineLabel(),
                                TextEntry::make('hardware.gpu')
                                    ->label('GPU')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->hidden(fn($state) => empty($state))
                                    ->inlineLabel(),
                                TextEntry::make('hardware.os')
                                    ->label(__('Operating System'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->hidden(fn($state) => empty($state))
                                    ->inlineLabel(),
                                TextEntry::make('hardware.manufacturer')
                                    ->label('Manufacturer')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('hardware.accessories')
                                    ->label('Accessories')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('hardware.warranty_expiration')
                                    ->label('Warranty Expiration Date')
                                    ->date()
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('hardware.bitlocker_status')
                                    ->label(__('BitLocker Status'))
                                    ->getStateUsing(fn ($record) => $record->hardware?->resolveEffectiveBitlockerDisplay($record->asset_status)['label'] ?? __('N/A'))
                                    ->badge()
                                    ->color(fn ($record) => $record->hardware?->resolveEffectiveBitlockerDisplay($record->asset_status)['color'] ?? 'secondary')
                                    ->weight(FontWeight::Bold)
                                    ->inlineLabel(),
                                TextEntry::make('hardware.bitlocker_reason')
                                    ->label(__('BitLocker Reason'))
                                    ->getStateUsing(fn ($record) => $record->hardware?->resolveEffectiveBitlockerDisplay($record->asset_status)['reason'])
                                    ->weight(FontWeight::Bold)
                                    ->hidden(fn ($state) => empty($state))
                                    ->inlineLabel(),
                                RepeatableEntry::make('bitlocker_drives_list')
                                    ->label(__('BitLocker Drives & Recovery Keys'))
                                    ->contained(false)
                                    ->columnSpanFull()
                                    ->getStateUsing(function ($record) {
                                        $hardware = $record->hardware;
                                        if (!$hardware) {
                                            return [];
                                        }
                                        $canView = \App\Models\Hardware::canUserViewBitlockerKey();
                                        return array_map(function (array $item) use ($canView) {
                                            $key = $item['recovery_key'] ?? null;
                                            return [
                                                'drive' => $item['drive'] ?? 'C:',
                                                'key_id' => $item['key_id'] ?? null,
                                                'recovery_key' => empty($key)
                                                    ? null
                                                    : ($canView ? $key : '••••-••••-••••-••••'),
                                            ];
                                        }, $hardware->getNormalizedBitlockerDrives());
                                    })
                                    ->hidden(fn($record) => empty($record->hardware?->getNormalizedBitlockerDrives()))
                                    ->schema([
                                        TextEntry::make('drive')
                                            ->hiddenLabel()
                                            ->badge()
                                            ->color('primary')
                                            ->weight(FontWeight::Bold)
                                            ->columnSpan(['default' => 12, 'md' => 1]),
                                        TextEntry::make('key_id')
                                            ->label('Key ID')
                                            ->inlineLabel()
                                            ->weight(FontWeight::Medium)
                                            ->copyable(fn($state) => !empty($state))
                                            ->copyMessage(__('Copied!'))
                                            ->placeholder(__('N/A'))
                                            ->columnSpan(['default' => 12, 'md' => 5]),
                                        TextEntry::make('recovery_key')
                                            ->label('Key')
                                            ->inlineLabel()
                                            ->weight(FontWeight::Bold)
                                            ->fontFamily(\Filament\Support\Enums\FontFamily::Mono)
                                            ->copyable(fn($state) => !empty($state) && $state !== '••••-••••-••••-••••' && \App\Models\Hardware::canUserViewBitlockerKey())
                                            ->copyMessage(__('Copied!'))
                                            ->placeholder(__('N/A'))
                                            ->columnSpan(['default' => 12, 'md' => 6]),
                                    ])
                                    ->columns(12),
                            ])
                            ->columns(2)
                            ->visible(fn($record) => $record->asset_type === 'hardware'),

                        // Section::make('Attached Software')
                        //     ->schema([
                        //         RepeatableEntry::make('hardware.software')
                        //             ->schema([
                        //                 TextEntry::make('asset.brand')
                        //                     ->label('Brand')
                        //                     ->getStateUsing(function ($record) {
                        //                         // $record here is the Software model
                        //                         return Asset::find($record->asset_id)->brand ?? 'N/A';
                        //                     })
                        //                     ->weight(FontWeight::Bold),
                        //                 TextEntry::make('asset.model')
                        //                     ->label('Model')
                        //                     ->getStateUsing(function ($record) {
                        //                         return Asset::find($record->asset_id)->model ?? 'N/A';
                        //                     })
                        //                     ->weight(FontWeight::Bold),
                        //                 TextEntry::make('version')
                        //                     ->label('Version')
                        //                     ->weight(FontWeight::Bold),
                        //                 TextEntry::make('license_key')
                        //                     ->label('License Key')
                        //                     ->weight(FontWeight::Bold),
                        //             ])
                        //             ->columns(2)
                        //     ])
                        //     ->visible(fn($record) => $record->asset_type === 'hardware'), // Only show for hardware assets

                        Section::make('Software Details')
                            ->icon('heroicon-o-code-bracket')
                            ->schema([
                                TextEntry::make('software.version')
                                    ->label(__('Version'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('software.license_key')
                                    ->label('License Key')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('software_type')
                                    ->label(__('Software Type'))
                                    ->getStateUsing(function ($record): string {
                                        $software = $record->software;
                                        $softwareType = SoftwareType::find($software->software_type ?? null);
                                        return $softwareType ? $softwareType->software_type : 'N/A';
                                    })
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('license_type')
                                    ->label(__('License Type'))
                                    ->getStateUsing(function ($record): string {
                                        $software = $record->software;
                                        $licenseType = LicenseType::find($software->license_type ?? null);
                                        return $licenseType ? $licenseType->license_type : 'N/A';
                                    })
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                            ])
                            ->columns(2)
                            ->visible(fn($record) => $record->asset_type === 'software'),

                        Section::make('Peripherals Details')
                            ->schema([
                                TextEntry::make('peripherals_type')
                                    ->label('Peripheral Type')
                                    ->getStateUsing(function ($record): string {
                                        $peripheral = $record->peripherals;
                                        $peripheralType = PeripheralType::find($peripheral->peripherals_type ?? null);
                                        return $peripheralType ? $peripheralType->peripherals_type : 'N/A';
                                    })
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('peripherals.IS_Code')
                                    ->label('IS Code')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('peripherals.specifications')
                                    ->label(__('Cấu hình & Ghi chú (RAM, SSD, VGA...)'))
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('peripherals.manufacturer')
                                    ->label('Manufacturer')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('peripherals.warranty_expiration')
                                    ->label('Warranty Expiration Date')
                                    ->date()
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                            ])
                            ->columns(2)
                            ->visible(fn($record) => $record->asset_type === 'peripherals'),
                    ])->columnSpan(['lg' => 5]),
                Group::make()
                    ->schema([
                        Section::make('Lifecycle Information')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                TextEntry::make('lifecycle.acquisition_date')
                                    ->label('Acquired Date')
                                    ->date()
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                                TextEntry::make('lifecycle.retirement_date')
                                    ->label('Retirement Date')
                                    ->date()
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20)
                                    ->tooltip(function (TextEntry $component): ?string {
                                        $state = $component->getState();

                                        if (strlen($state) <= $component->getCharacterLimit()) {
                                            return null;
                                        }
                                        return $state;
                                    }),
                            ])
                            ->columns(2),

                        Section::make('Purchase Information')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                TextEntry::make('purchases.purchase_order_no')
                                    ->label('PO. No.')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.sales_invoice_no')
                                    ->label('SI. No.')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.purchase_order_date')
                                    ->label('PO. Date')
                                    ->date()
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.purchase_order_amount')
                                    ->label('PO. Cost')
                                    ->money('php')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                            ])
                            ->columns(2),

                        Section::make('Vendor Information')
                            ->icon('heroicon-o-shopping-cart')
                            ->schema([
                                TextEntry::make('purchases.vendor.name')
                                    ->label('Vendor Name')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.address_1')
                                    ->label('Address 1')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.address_2')
                                    ->label('Address 2')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.city')
                                    ->label('City')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.tel_no_1')
                                    ->label('Telephone No. 1')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.tel_no_2')
                                    ->label('Telephone No. 2')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.contact_person')
                                    ->label('Contact Person')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.mobile_number')
                                    ->label('Mobile Number')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.email')
                                    ->label('Email')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.url')
                                    ->label('URL')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                                TextEntry::make('purchases.vendor.remarks')
                                    ->label('Remarks')
                                    ->weight(FontWeight::Bold)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->copyMessageDuration(1000)
                                    ->placeholder(__('N/A'))
                                    ->inlineLabel()
                                    ->limit(20),
                            ])
                            ->columns(2),
                    ])->columnSpan(['lg' => 3]),
            ])
            ->columns([
                'lg' => 8
            ]);
        ;
    }
}
