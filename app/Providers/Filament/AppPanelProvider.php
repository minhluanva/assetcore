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
use Filament\FontProviders\LocalFontProvider;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('user')
            ->spa()
            ->font('system-ui', provider: LocalFontProvider::class)
            ->favicon(asset('favicon.png'))
            ->defaultAvatarProvider(\App\Filament\AvatarProviders\LocalSvgAvatarProvider::class)
            ->brandName('AssetCore')
            ->login(CustomLogin::class)
            // ->registration(Register::class)
            ->sidebarWidth('17rem')
            ->sidebarCollapsibleOnDesktop()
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
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn() => new \Illuminate\Support\HtmlString('
                    <link rel="manifest" href="' . asset('manifest.json') . '">
                    <meta name="theme-color" content="#2563eb">
                    <link rel="apple-touch-icon" href="' . asset('icons/icon-192x192.png') . '">
                ' . view('filament.components.compact-theme-styles')->render()),
            )
            ->renderHook(
                'panels::user-menu.before',
                fn(): string => view('filament.components.panel-switch')->render(),
            )
            ->renderHook(
                'panels::body.end',
                fn(): string => '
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
