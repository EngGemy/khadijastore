<?php

namespace App\Providers\Filament;

use App\Filament\Resources\ProductResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('سند · لوحة التحكم')
            ->brandLogo(asset('seed/logo.jpg'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('seed/logo.jpg'))
            ->font('Cairo')
            ->colors([
                'primary' => Color::hex('#2F4A10'),
                'warning' => Color::hex('#E8A33D'),
                'info' => Color::hex('#3B82F6'),
                'indigo' => Color::Indigo,
                'success' => Color::hex('#16A34A'),
                'danger' => Color::hex('#B23A2E'),
                'gray' => Color::Stone,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17.5rem')
            ->collapsedSidebarWidth('4.5rem')
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render(<<<'HTML'
                    <style>
                        :root {
                            --fi-sanad-brand: #2F4A10;
                            --fi-sanad-gold: #E8A33D;
                            --fi-sanad-soft: #FAF7F0;
                        }
                    </style>
                HTML),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => Blade::render(<<<'HTML'
                    <a
                        href="{{ $url }}"
                        class="fi-btn fi-sanad-quick-add relative inline-flex items-center justify-center gap-x-1 rounded-xl px-3.5 py-2 text-sm font-semibold text-white shadow-sm outline-none transition duration-75 focus-visible:ring-2"
                    >
                        <x-filament::icon icon="heroicon-m-plus" class="h-5 w-5" />
                        <span>إضافة منتج</span>
                    </a>
                HTML, [
                    'url' => ProductResource::getUrl('create'),
                ]),
            )
            ->navigationGroups([
                NavigationGroup::make('المبيعات')->collapsible(),
                NavigationGroup::make('العملاء')->collapsible(),
                NavigationGroup::make('التشغيل')->collapsible(),
                NavigationGroup::make('الكتالوج')->collapsible(),
                NavigationGroup::make('التقارير')->collapsible(),
                NavigationGroup::make('ذكاء سند')->collapsible(),
                NavigationGroup::make('الإعدادات')->collapsible()->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->authenticatedRoutes(function () {
                \Illuminate\Support\Facades\Route::get('/orders/invoices', [\App\Http\Controllers\Admin\OrderInvoiceController::class, 'bulk'])
                    ->name('orders.invoices');
                \Illuminate\Support\Facades\Route::get('/orders/{order}/invoice', [\App\Http\Controllers\Admin\OrderInvoiceController::class, 'show'])
                    ->name('orders.invoice');
                \Illuminate\Support\Facades\Route::get('/orders/packing-slips', [\App\Http\Controllers\Admin\OrderPackingSlipController::class, 'bulk'])
                    ->name('orders.packing-slips');
                \Illuminate\Support\Facades\Route::get('/orders/{order}/packing-slip', [\App\Http\Controllers\Admin\OrderPackingSlipController::class, 'show'])
                    ->name('orders.packing-slip');
                \Illuminate\Support\Facades\Route::get('/orders/{order}/usage-schedule', [\App\Http\Controllers\Admin\OrderUsageScheduleController::class, 'show'])
                    ->name('orders.usage-schedule');
                \Illuminate\Support\Facades\Route::get('/orders/{order}/usage-plans/{plan}', [\App\Http\Controllers\Admin\OrderUsageScheduleController::class, 'showSaved'])
                    ->name('orders.usage-schedule.saved');
            })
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
            ->authMiddleware([Authenticate::class]);
    }
}
