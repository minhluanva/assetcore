<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LdapAuthService::class, function ($app) {
            return new LdapAuthService(
                host: config('auth.ldap.host', 'ldap://192.168.100.2'),
                dn: config('auth.ldap.dn', 'DC=ctmatsuyard,DC=com'),
                domain: config('auth.ldap.domain', 'ctmatsuyard.com')
            );
        });

    }

    public function boot(): void
    {
        // Dynamic mail config — cached so every Filament/Livewire request does not hit the DB.
        if (config('app.env') !== 'testing') {
            try {
                $mailSetting = Cache::remember('app.active_mail_setting', 3600, function () {
                    if (!Schema::hasTable('mail_settings')) {
                        return null;
                    }

                    return \App\Models\MailSetting::where('is_active', true)->first();
                });

                if ($mailSetting) {
                    config([
                        'mail.mailers.smtp.host' => $mailSetting->mail_host ?? config('mail.mailers.smtp.host'),
                        'mail.mailers.smtp.port' => $mailSetting->mail_port ?? config('mail.mailers.smtp.port'),
                        'mail.mailers.smtp.encryption' => $mailSetting->mail_encryption ?? config('mail.mailers.smtp.encryption'),
                        'mail.mailers.smtp.username' => $mailSetting->mail_username ?? config('mail.mailers.smtp.username'),
                        'mail.mailers.smtp.password' => $mailSetting->mail_password ?? config('mail.mailers.smtp.password'),
                        'mail.from.address' => $mailSetting->mail_from_address ?? config('mail.from.address'),
                        'mail.from.name' => $mailSetting->mail_from_name ?? config('mail.from.name'),
                    ]);
                }
            } catch (\Exception $e) {
                \Log::warning('Dynamic mail config failed: ' . $e->getMessage());
            }
        }

        \BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch::configureUsing(function (\BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch $switch) {
            $switch
                ->locales(['en', 'vi', 'ja']) // English, Vietnamese, Japanese
                ->labels([
                    'en' => '🇺🇸 EN',
                    'vi' => '🇻🇳 VI',
                    'ja' => '🇯🇵 JA',
                ])
                ->userPreferredLocale(function () {
                    $locale = auth()->check() ? auth()->user()->locale : null;
                    // \Log::info("LanguageSwitch: userPreferredLocale check for " . (auth()->check() ? auth()->user()->username : 'guest') . " = " . $locale);
                    return $locale;
                });
        });

        // Event::listen(\BezhanSalleh\FilamentLanguageSwitch\Events\LocaleChanged::class, function ($event) {
        //     \Log::info("LanguageSwitch: LocaleChanged event received: " . $event->locale);
        //     session(['locale' => $event->locale]);
        //     if (auth()->check()) {
        //         auth()->user()->update(['locale' => $event->locale]);
        //         \Log::info("LanguageSwitch: User " . auth()->user()->username . " locale updated to " . $event->locale);
        //     }
        // });

        // Register Model Observers
        \App\Models\Asset::observe(\App\Observers\AssetObserver::class);
        \App\Models\Assignment::observe(\App\Observers\AssignmentObserver::class);
        \App\Models\AssignmentStatus::observe(\App\Observers\AssignmentStatusObserver::class);
        \App\Models\AssetStatus::observe(\App\Observers\AssetStatusObserver::class);
        \App\Models\RestockOrder::observe(\App\Observers\RestockOrderObserver::class);
    }

    /**
     * Bootstrap any application services.
     */





}
