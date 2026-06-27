<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\AssetRequestResource;
use App\Filament\App\Resources\SupportTicketResource;
use Filament\Widgets\Widget;

class QuickActionsWidget extends Widget
{
    protected static string $view = 'filament.app.widgets.quick-actions-widget';

    protected static ?int $sort = -3;

    protected int | string | array $columnSpan = 'full';

    public function getActions(): array
    {
        return [
            [
                'label' => __('Report an Issue'),
                'icon' => 'heroicon-o-lifebuoy',
                'color' => 'danger',
                'url' => SupportTicketResource::getUrl('create'),
            ],
            [
                'label' => __('Request New Asset'),
                'icon' => 'heroicon-o-plus-circle',
                'color' => 'success',
                'url' => AssetRequestResource::getUrl('create'),
            ],
        ];
    }
}
