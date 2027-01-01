<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Providers;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\ServiceProvider;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\PanelAdmin\Shared\Http\RenderPanelErrors;
use Vevey\Payments\Models\Payment;

final class PanelAdminServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(RenderPanelErrors::class, AppServiceProvider::ERROR_PAGES);
    }

    /**
     * The domain modules declare no relation to one another (ADR 8), so the panel, which sits above all of them, gives orders
     * their payments and the people behind them, and gives stock rows their product (also one removed from the catalog, which
     * keeps its history) and the origin of each movement (an order or a stock operation, through the morph map).
     */
    public function boot(): void
    {
        StockLevel::resolveRelationUsing('product', static fn (StockLevel $level): BelongsTo => $level->belongsTo(Product::class, 'product_id')->withTrashed());
        StockMovement::resolveRelationUsing('product', static fn (StockMovement $movement): BelongsTo => $movement->belongsTo(Product::class, 'product_id')->withTrashed());
        StockMovement::resolveRelationUsing('reference', static fn (StockMovement $movement): MorphTo => $movement->morphTo('reference', 'reference_type', 'reference_id'));
        Order::resolveRelationUsing('payments', static fn (Order $order): HasMany => $order->hasMany(Payment::class, 'order_id')->oldest());
        Order::resolveRelationUsing('seller', static fn (Order $order): BelongsTo => $order->belongsTo(User::class, 'seller_id'));
        OrderStatusHistory::resolveRelationUsing('user', static fn (OrderStatusHistory $history): BelongsTo => $history->belongsTo(User::class, 'user_id'));
    }
}
