<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Providers;

use App\Models\User;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\PanelAdmin\Filament\Auth\Login;
use Vevey\Payments\Models\Payment;

final class AdminPanelProvider extends PanelProvider
{
    /**
     * The domain modules declare no relation to one another (ADR 8), so the panel, which sits above all of them, gives orders
     * their payments and the people behind them, and gives stock rows their product (also one removed from the catalog, which keeps its history) and the origin of each movement (an order or a stock operation, through the morph map).
     */
    public function boot(): void
    {
        StockLevel::resolveRelationUsing('product', static fn (StockLevel $level): BelongsTo => $level->belongsTo(Product::class, 'product_id')->withTrashed());
        StockMovement::resolveRelationUsing('product', static fn (StockMovement $movement): BelongsTo => $movement->belongsTo(Product::class, 'product_id')->withTrashed());
        Order::resolveRelationUsing('payments', static fn (Order $order): HasMany => $order->hasMany(Payment::class, 'order_id')->oldest());
        Order::resolveRelationUsing('seller', static fn (Order $order): BelongsTo => $order->belongsTo(User::class, 'seller_id'));
        OrderStatusHistory::resolveRelationUsing('user', static fn (OrderStatusHistory $history): BelongsTo => $history->belongsTo(User::class, 'user_id'));
        StockMovement::resolveRelationUsing('reference', static fn (StockMovement $movement): MorphTo => $movement->morphTo('reference', 'reference_type', 'reference_id'));
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->strictAuthorization()
            ->databaseNotifications()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: __DIR__ . '/../Filament/Resources', for: 'Vevey\PanelAdmin\Filament\Resources')
            ->discoverPages(in: __DIR__ . '/../Filament/Pages', for: 'Vevey\PanelAdmin\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: __DIR__ . '/../Filament/Widgets', for: 'Vevey\PanelAdmin\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
