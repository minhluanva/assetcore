<?php

namespace App\Providers\Filament;
use App\Http\Middleware\CheckRole;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Filament\Support\AssignmentGlobalSearchProvider;
use App\Filament\Support\StockNavigation;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationItem;
use Filament\Support\Enums\MaxWidth;
use App\Filament\Pages\Auth\Login as CustomLogin;
use App\Http\Middleware\SetUserLocale;
use App\Filament\Pages\Auth\EditProfile;
use Filament\FontProviders\LocalFontProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->spa()
            ->font('system-ui', provider: LocalFontProvider::class)
            ->favicon(asset('favicon.png'))
            ->brandName('AssetCore')
            ->login(CustomLogin::class)
            ->profile(EditProfile::class)
            ->sidebarWidth('17rem')
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Blue,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            // ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            // ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->navigationItems([
                NavigationItem::make('stock')
                    ->label(StockNavigation::MODULE_LABEL)
                    ->icon('heroicon-o-archive-box')
                    ->sort(15)
                    ->url(fn(): string => StockNavigation::inventoryUrl())
                    ->isActiveWhen(fn(): bool => StockNavigation::isStockRoute()),
            ])
            ->maxContentWidth(MaxWidth::Full)
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn() => view('filament.components.compact-theme-styles')
            )
            ->renderHook(
                'panels::sidebar.nav.start',
                fn() => view('filament.components.sidebar-assignments-item')
            )
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Assets'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Consumables Management'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Lifecycle'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Transactions'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Employees'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Organization'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Categories'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Types'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Manage Statuses'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Warehouse Management'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Requests & Support'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Reports'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Infrastructure'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Filament Shield'))
                    ->collapsed(),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(__('Security'))
                    ->collapsed(),
            ])
            ->widgets([
                \App\Filament\Widgets\AdminOverviewWidget::class,
                \App\Filament\App\Widgets\StockByCategoryChart::class,
                \App\Filament\App\Widgets\RequestStatusChart::class,
                \App\Filament\App\Widgets\TopDepartmentUsageChart::class,
                \App\Filament\App\Widgets\TopRequestedItemsWidget::class,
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
                // CheckRole::class . ':admin',
            ])

            ->globalSearch(AssignmentGlobalSearchProvider::class)
            ->maxContentWidth(MaxWidth::Full)
            ->unsavedChangesAlerts()
            ->breadcrumbs(true)
            ->collapsibleNavigationGroups()
            ->sidebarFullyCollapsibleOnDesktop()
            ->viteTheme([
                'resources/css/app.css',
            ])
            // ->renderHook(

            //     'panels::auth.login.form.after',
            //     fn() => view('auth.socialite.admin-google'),

            // )
            // ->renderHook(

            //     'panels::auth.login.form.after',
            //     fn() => view('auth.socialite.admin-microsoft'),

            // )
            ->databaseNotifications()
            ->databaseNotificationsPolling('300s')
            ->plugins([
                FilamentShieldPlugin::make()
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
            ->renderHook(
                'panels::head.done',
                function (): string {
                    $html = '
                        <link rel="manifest" href="' . asset('manifest.json') . '">
                        <meta name="theme-color" content="#2563eb">
                        <link rel="apple-touch-icon" href="' . asset('icons/icon-192x192.png') . '">
                    ';

                    if (session()->pull('just_logged_in')) {
                        $html .= '
                            <script>
                                document.addEventListener("alpine:init", () => {
                                    // Đợi một nhịp để store được khởi tạo bởi Filament
                                    setTimeout(() => {
                                        if (window.Alpine && window.Alpine.store("sidebar")) {
                                            const groupLabels = Array.from(document.querySelectorAll(".fi-sidebar-group"))
                                                .map(el => el.getAttribute("data-group-label"))
                                                .filter(Boolean);
                                            
                                            if (groupLabels.length > 0) {
                                                window.Alpine.store("sidebar").collapsedGroups = groupLabels;
                                            }
                                        }
                                    }, 0);
                                });
                            </script>
                        ';
                    }

                    return $html;
                }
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
