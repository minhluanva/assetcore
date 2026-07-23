<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\App\Pages\Auth\Register;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Navigation\MenuItem;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Support\Enums\MaxWidth;
use App\Filament\Pages\Auth\Login as CustomLogin;
use App\Http\Middleware\SetUserLocale;
class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->spa()
            ->favicon(asset('favicon.png'))
            ->brandName('AssetCore')
            ->login(CustomLogin::class)
            // ->registration(Register::class)
            ->colors([
                'primary' => Color::Blue,
                'secondary' => Color::Stone,
            ])
            ->plugins([
                \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make()
                    ->gridColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 4,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
                \Filament\SpatieLaravelTranslatablePlugin::make()
                    ->defaultLocales(['en', 'vi', 'ja']),
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                \App\Filament\App\Pages\Dashboard::class,
            ])
            ->widgets([
                \App\Filament\App\Widgets\AppDashboardStats::class,
                \App\Filament\App\Widgets\MyRecentRequestsWidget::class,
                \App\Filament\App\Widgets\MyHandoversWidget::class,
                \App\Filament\App\Widgets\MyAssetsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])

            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Assets')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Requests & Support')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Warehouse Management')),
            ])
            ->maxContentWidth(MaxWidth::Full)
            ->breadcrumbs(false)
            ->sidebarFullyCollapsibleOnDesktop()
            // ->renderHook(
            //     'panels::auth.login.form.after',
            //     fn() => view('auth.socialite.admin-google')
            // )
            ->databaseNotifications()
            ->breadcrumbs(true)
            ->viteTheme([
                'resources/css/app.css',
            ])
            ->databaseNotificationsPolling('300s')
            ->renderHook(
                'panels::head.done',
                fn (): string => '
                    <link rel="preconnect" href="https://fonts.googleapis.com">
                    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
                    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
                    <link rel="manifest" href="' . asset('manifest.json') . '">
                    <meta name="theme-color" content="#2563eb">
                    <link rel="apple-touch-icon" href="' . asset('icons/icon-192x192.png') . '">
                ',
            )
            ->renderHook(
                'panels::user-menu.before',
                fn (): string => view('filament.components.panel-switch')->render(),
            )
            ->renderHook(
                'panels::body.end',
                fn (): string => '
                    <script data-navigate-once>
                        if ("serviceWorker" in navigator) {
                            window.addEventListener("load", () => {
                                navigator.serviceWorker.register("' . asset('sw.js') . '");
                            });
                        }
                    </script>
                ',
            );
    }
}
