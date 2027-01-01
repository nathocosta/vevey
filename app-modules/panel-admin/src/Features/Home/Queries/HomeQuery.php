<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Home\Queries;

use App\Enums\Tone;
use App\Models\User;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Home\Data\HomeCardData;

/**
 * What waits for someone: each number links to the list it counts, and only who may open that list sees it.
 */
final readonly class HomeQuery
{
    /**
     * @return list<HomeCardData>
     */
    public function cards(User $user): array
    {
        $cards = [];

        if ($user->can('viewAny', Order::class)) {
            $toPrepare = Order::query()->where('fulfillment_status', FulfillmentStatus::Pending)->where('payment_status', OrderPaymentStatus::Paid)->count();
            $toDecide = Order::query()->waitingForStockDecision()->count();

            $cards[] = new HomeCardData('Pedidos para separar', $toPrepare, 'Pagos e ainda não separados', $toPrepare > 0 ? Tone::Info : Tone::Neutral, $this->orders(['fulfillment_status' => FulfillmentStatus::Pending->value, 'payment_status' => OrderPaymentStatus::Paid->value]));
            $cards[] = new HomeCardData('Pagos sem baixa no estoque', $toDecide, 'Entregar mesmo assim ou estornar', $toDecide > 0 ? Tone::Danger : Tone::Neutral, $this->orders(['waiting_for_stock_decision' => '1']));
        }

        if ($user->can('viewAny', StockLevel::class)) {
            $below = StockLevel::query()->belowReorderPoint()->count();
            $negative = StockLevel::query()->negative()->count();

            $cards[] = new HomeCardData('Produtos para repor', $below, 'Abaixo do ponto de reposição', $below > 0 ? Tone::Warning : Tone::Neutral, $this->levels('below_reorder_point'));
            $cards[] = new HomeCardData('Saldo negativo', $negative, 'Confira a prateleira e faça a contagem', $negative > 0 ? Tone::Danger : Tone::Neutral, $this->levels('negative'));
        }

        return $cards;
    }

    /**
     * @param  array<string, string>  $filter
     */
    private function orders(array $filter): string
    {
        return route('admin.orders.index', ['filter' => $filter], absolute: false);
    }

    private function levels(string $filter): string
    {
        return route('admin.stock-levels.index', ['filter' => [$filter => '1']], absolute: false);
    }
}
