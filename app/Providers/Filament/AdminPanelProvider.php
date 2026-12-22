<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ProductResource;
use App\Http\Controllers\Admin\OrderExportController;
use App\Http\Controllers\Admin\OrderInvoiceController;
use App\Http\Controllers\Admin\OrderPackingSlipController;
use App\Http\Controllers\Admin\OrderUsageScheduleController;
use App\Http\Middleware\SetAdminLocale;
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
use Illuminate\Support\Facades\Route;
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
                    <div class="fi-sanad-quick-actions">
                        <a
                            href="{{ $orderUrl }}"
                            class="fi-btn fi-sanad-quick-add relative inline-flex items-center justify-center gap-x-1 rounded-xl px-3.5 py-2 text-sm font-semibold text-white shadow-sm outline-none transition duration-75 focus-visible:ring-2"
                        >
                            <x-filament::icon icon="heroicon-m-plus" class="h-5 w-5" />
                            <span>طلب جديد</span>
                        </a>
                        <a
                            href="{{ $productUrl }}"
                            class="fi-btn fi-sanad-quick-product relative inline-flex items-center justify-center gap-x-1 rounded-xl px-3 py-2 text-sm font-semibold outline-none transition duration-75 focus-visible:ring-2"
                        >
                            <span>منتج</span>
                        </a>
                    </div>
                HTML, [
                    'orderUrl' => OrderResource::getUrl('create'),
                    'productUrl' => ProductResource::getUrl('create'),
                ]),
            )
            ->navigationGroups([
                NavigationGroup::make('المبيعات')->collapsible(),
                NavigationGroup::make('التشغيل')->collapsible(),
                NavigationGroup::make('العملاء')->collapsible()->collapsed(),
                NavigationGroup::make('الكتالوج')->collapsible()->collapsed(),
                NavigationGroup::make('التقارير')->collapsible()->collapsed(),
                NavigationGroup::make('ذكاء سند')->collapsible()->collapsed(),
                NavigationGroup::make('الإعدادات')->collapsible()->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->authenticatedRoutes(function () {
                Route::get('/orders/export.xlsx', OrderExportController::class)
                    ->name('orders.export');
                Route::get('/orders/invoices', [OrderInvoiceController::class, 'bulk'])
                    ->name('orders.invoices');
                Route::get('/orders/{order}/invoice', [OrderInvoiceController::class, 'show'])
                    ->name('orders.invoice');
                Route::get('/orders/packing-slips', [OrderPackingSlipController::class, 'bulk'])
                    ->name('orders.packing-slips');
                Route::get('/orders/{order}/packing-slip', [OrderPackingSlipController::class, 'show'])
                    ->name('orders.packing-slip');
                Route::get('/orders/{order}/usage-schedule', [OrderUsageScheduleController::class, 'show'])
                    ->name('orders.usage-schedule');
                Route::get('/orders/{order}/usage-plans/{plan}', [OrderUsageScheduleController::class, 'showSaved'])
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
                SetAdminLocale::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
