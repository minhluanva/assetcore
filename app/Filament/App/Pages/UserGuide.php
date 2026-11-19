<?php

namespace App\Filament\App\Pages;

use Filament\Pages\Page;

class UserGuide extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static string $view = 'filament.app.pages.user-guide';

    protected static ?int $navigationSort = 100;

    public static function getNavigationGroup(): ?string
    {
        return __('Requests & Support');
    }

    public static function getNavigationLabel(): string
    {
        return __('User Guide');
    }

    public function getTitle(): string
    {
        return __('AssetCore User Guide');
    }
}
