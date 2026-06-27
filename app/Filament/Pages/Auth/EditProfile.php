<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;
use Illuminate\Support\Facades\Auth;

class EditProfile extends BaseEditProfile
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('Profile Information'))
                    ->icon('heroicon-o-user-circle')
                    ->schema([
                        $this->getNameFormComponent()
                            ->label(__('Name')),
                        $this->getEmailFormComponent()
                            ->label(__('Email')),
                        $this->getPasswordFormComponent()
                            ->label(__('New Password')),
                        $this->getPasswordConfirmationFormComponent()
                            ->label(__('Confirm Password')),
                    ]),

                Section::make(__('Display Preferences'))
                    ->icon('heroicon-o-language')
                    ->description(__('Choose your preferred language for the interface. This setting is saved and will be applied every time you log in.'))
                    ->schema([
                        Select::make('locale')
                            ->label(__('Interface Language'))
                            ->options([
                                'en' => '🇬🇧 ' . __('English'),
                                'vi' => '🇻🇳 ' . __('Vietnamese'),
                                'ja' => '🇯🇵 ' . __('Japanese'),
                            ])
                            ->default(fn () => Auth::user()?->locale ?? app()->getLocale())
                            ->required()
                            ->native(false)
                            ->helperText(__('Changing language will take effect on next page load.')),
                    ]),
            ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Immediately apply the new locale for the current request/response
        if (!empty($data['locale'])) {
            app()->setLocale($data['locale']);
        }

        return $data;
    }
}
