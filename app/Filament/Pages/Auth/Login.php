<?php

namespace App\Filament\Pages\Auth;

use App\Services\LdapAuthService;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getUsernameFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getRememberFormComponent(),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getUsernameFormComponent(): Component
    {
        return TextInput::make('username')
            ->label(__('Username'))
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();

        try {
            $user = app(LdapAuthService::class)->authenticateAndSyncUser(
                username: $data['username'],
                password: $data['password'],
            );

            Auth::guard('web')->login($user, $data['remember'] ?? false);
            session()->regenerate();
            session(['just_logged_in' => true]);

            return app(LoginResponse::class);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('LDAP Authentication Error: ' . $e->getMessage(), ['exception' => $e]);

            throw ValidationException::withMessages([
                'data.username' => __('Login error. Please try again.'),
            ]);
        }
    }
}