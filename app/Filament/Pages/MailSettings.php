<?php

namespace App\Filament\Pages;

use App\Notifications\FlexibleNotification;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Pages\Page;

class MailSettings extends Page implements \Filament\Forms\Contracts\HasForms
{
    use \Filament\Forms\Concerns\InteractsWithForms;
    use HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static string $view = 'filament.pages.mail-settings';

    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('Mail Settings');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Security');
    }

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return __('Mail Settings');
    }

    public function mount(): void
    {
        $settings = \App\Models\MailSetting::where('is_active', true)->first();

        if ($settings) {
            $this->form->fill([
                'mail_host' => $settings->mail_host,
                'mail_port' => $settings->mail_port,
                'mail_encryption' => $settings->mail_encryption,
                'mail_username' => $settings->mail_username,
                'mail_password' => $settings->mail_password,
                'mail_from_address' => $settings->mail_from_address,
                'mail_from_name' => $settings->mail_from_name,
                'mail_group' => $settings->mail_group,
                'accounting_cc' => $settings->accounting_cc,
                'auto_send_handovers_to_accounting' => (bool) $settings->auto_send_handovers_to_accounting,
                'auto_send_types' => $settings->auto_send_types ?: ['Outbound', 'Inbound', 'Transfer'],
            ]);
            return;
        }

        $this->form->fill([
            'mail_host' => config('mail.mailers.smtp.host'),
            'mail_port' => config('mail.mailers.smtp.port'),
            'mail_encryption' => config('mail.mailers.smtp.encryption'),
            'mail_username' => config('mail.mailers.smtp.username'),
            'mail_password' => config('mail.mailers.smtp.password'),
            'mail_from_address' => config('mail.from.address'),
            'mail_from_name' => config('mail.from.name'),
            'mail_group' => env('MAIL_GROUP'),
            'accounting_cc' => env('MAIL_ACCOUNTING_CC'),
            'auto_send_handovers_to_accounting' => filter_var(env('MAIL_AUTO_SEND_HANDOVERS_TO_ACCOUNTING', false), FILTER_VALIDATE_BOOL),
            'auto_send_types' => ['Outbound', 'Inbound', 'Transfer'],
        ]);
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();
            $autoSendTypes = $data['auto_send_types'] ?? ['Outbound', 'Inbound', 'Transfer'];

            \App\Models\MailSetting::updateOrCreate(
                ['is_active' => true],
                [
                    'mail_host' => $data['mail_host'],
                    'mail_port' => $data['mail_port'],
                    'mail_encryption' => $data['mail_encryption'],
                    'mail_username' => $data['mail_username'],
                    'mail_password' => $data['mail_password'],
                    'mail_from_address' => $data['mail_from_address'],
                    'mail_from_name' => $data['mail_from_name'],
                    'mail_group' => $data['mail_group'],
                    'accounting_cc' => $data['accounting_cc'] ?? null,
                    'auto_send_handovers_to_accounting' => (bool) ($data['auto_send_handovers_to_accounting'] ?? false),
                    'auto_send_types' => array_values($autoSendTypes),
                ]
            );

            $this->updateEnvFile([
                'MAIL_MAILER' => 'smtp',
                'MAIL_HOST' => $data['mail_host'],
                'MAIL_PORT' => $data['mail_port'],
                'MAIL_USERNAME' => $data['mail_username'],
                'MAIL_PASSWORD' => '"' . $data['mail_password'] . '"',
                'MAIL_ENCRYPTION' => $data['mail_encryption'],
                'MAIL_FROM_ADDRESS' => $data['mail_from_address'],
                'MAIL_FROM_NAME' => '"' . $data['mail_from_name'] . '"',
                'MAIL_GROUP' => '"' . $data['mail_group'] . '"',
                'MAIL_ACCOUNTING_CC' => '"' . ($data['accounting_cc'] ?? '') . '"',
                'MAIL_AUTO_SEND_HANDOVERS_TO_ACCOUNTING' => ($data['auto_send_handovers_to_accounting'] ?? false) ? 'true' : 'false',
                'MAIL_AUTO_SEND_HANDOVER_TYPES' => '"' . implode(',', $autoSendTypes) . '"',
            ]);

            FilamentNotification::make()
                ->title(__('Mail settings saved & synced to .env!'))
                ->success()
                ->send();
        } catch (\Exception $e) {
            FilamentNotification::make()
                ->title(__('Error saving settings'))
                ->danger()
                ->body($e->getMessage())
                ->send();
        }
    }

    protected function updateEnvFile(array $values): void
    {
        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            return;
        }

        $content = file_get_contents($envPath);

        foreach ($values as $key => $value) {
            $line = "{$key}={$value}";

            if (preg_match("/^{$key}=/m", $content)) {
                $content = preg_replace("/^{$key}=.*/m", $line, $content);
            } else {
                $content .= "\n" . $line;
            }
        }

        $content = preg_replace("/\n\n+/", "\n\n", $content);

        file_put_contents($envPath, $content);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestMail')
                ->label(__('Send Test Email'))
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->form([
                    TextInput::make('test_email')
                        ->label(__('Recipient Email'))
                        ->email()
                        ->required()
                        ->default(auth()->user()->email),
                ])
                ->action(function (array $data) {
                    try {
                        $targetEmail = $data['test_email'];
                        $formData = $this->form->getState();

                        config([
                            'mail.mailers.smtp.host' => $formData['mail_host'],
                            'mail.mailers.smtp.port' => $formData['mail_port'],
                            'mail.mailers.smtp.encryption' => $formData['mail_encryption'],
                            'mail.mailers.smtp.username' => $formData['mail_username'],
                            'mail.mailers.smtp.password' => $formData['mail_password'],
                            'mail.from.address' => $formData['mail_from_address'],
                            'mail.from.name' => $formData['mail_from_name'],
                        ]);

                        \Illuminate\Support\Facades\Notification::route('mail', $targetEmail)
                            ->notify(new FlexibleNotification([
                                'title' => 'AssetCore Mail Test',
                                'message' => 'This is a test email using the settings currently visible in your Admin Panel. If you see this, your configuration is valid!',
                                'actionLabel' => 'Back to System',
                                'actionUrl' => url('/admin'),
                                'type' => 'success',
                            ]));

                        FilamentNotification::make()
                            ->title(__('Test email sent successfully!'))
                            ->success()
                            ->send();
                    } catch (\Exception $e) {
                        FilamentNotification::make()
                            ->title(__('Failed to send test email'))
                            ->danger()
                            ->body($e->getMessage())
                            ->send();
                    }
                }),
        ];
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('SMTP Configuration'))
                    ->description(__('Update your mail server credentials here. Changes take effect immediately.'))
                    ->schema([
                        TextInput::make('mail_host')->label(__('Mail Host'))->required(),
                        TextInput::make('mail_port')->label(__('Mail Port'))->required(),
                        TextInput::make('mail_encryption')->label(__('Encryption')),
                        TextInput::make('mail_username')->label(__('Username')),
                        TextInput::make('mail_password')->label(__('Password'))->password()->revealable(),
                    ])->columns(2),

                Section::make(__('Sender & Accounting Delivery'))
                    ->schema([
                        TextInput::make('mail_from_address')->label(__('From Address'))->required(),
                        TextInput::make('mail_from_name')->label(__('From Name'))->required(),
                        TextInput::make('mail_group')->label(__('Accounting recipients'))->placeholder('accounting@company.com'),
                        TextInput::make('accounting_cc')->label(__('Default CC'))->placeholder('manager@company.com; audit@company.com'),
                        Toggle::make('auto_send_handovers_to_accounting')
                            ->label(__('Automatically send completed handovers to Accounting'))
                            ->helperText(__('When enabled, fully signed handovers are emailed to Accounting with the PDF attached.'))
                            ->live(),
                        CheckboxList::make('auto_send_types')
                            ->label(__('Auto-send handover types'))
                            ->options([
                                'Outbound' => __('Outbound (Issue)'),
                                'Inbound' => __('Inbound (Return)'),
                                'Transfer' => __('Transfer'),
                            ])
                            ->columns(3)
                            ->default(['Outbound', 'Inbound', 'Transfer'])
                            ->visible(fn ($get) => (bool) $get('auto_send_handovers_to_accounting')),
                    ])->columns(2),
            ])
            ->statePath('data');
    }
}
