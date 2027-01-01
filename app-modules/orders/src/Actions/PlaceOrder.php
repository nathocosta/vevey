<?php

declare(strict_types=1);

namespace Vevey\Orders\Actions;

use App\Casts\MoneyCast;
use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use App\Support\DomainText;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Vevey\Catalog\Actions\FindProductsForSale;
use Vevey\Catalog\DTOs\ProductAttributeData;
use Vevey\Catalog\DTOs\ProductData;
use Vevey\Inventory\Actions\ReserveStock;
use Vevey\Inventory\Actions\SellWithoutReservation;
use Vevey\Inventory\DTOs\ReserveStockData;
use Vevey\Inventory\DTOs\SellStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Exceptions\InsufficientStock;
use Vevey\Orders\DTOs\OrderData;
use Vevey\Orders\DTOs\PlacedOrderData;
use Vevey\Orders\DTOs\PlaceOrderData;
use Vevey\Orders\DTOs\ShippingData;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Enums\OrderStatusKind;
use Vevey\Orders\Exceptions\CustomerAccountRequired;
use Vevey\Orders\Exceptions\OrderAlreadyPlaced;
use Vevey\Orders\Exceptions\OrderIsEmpty;
use Vevey\Orders\Exceptions\OrderQuantityRefused;
use Vevey\Orders\Exceptions\PaymentWindowClosed;
use Vevey\Orders\Exceptions\PriceChanged;
use Vevey\Orders\Exceptions\ProductsUnavailable;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;
use Vevey\Orders\Support\OrderNumbers;
use Vevey\Payments\Actions\CreateCharge;
use Vevey\Payments\Actions\FindOrderCharges;
use Vevey\Payments\Actions\RecordManualPayment;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\CreateChargeData;
use Vevey\Payments\DTOs\RecordManualPaymentData;
use Vevey\Payments\Exceptions\NoPaymentProvider;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;

/**
 * The one way an order is born, whatever the channel (ADR 4 and 5). Prices come from the catalog now and are copied into the
 * lines (ADR 3).
 *
 * - Site and WhatsApp: the order and its stock reservation are saved together, or neither is; the charge is opened only
 *   after that commit (ADR 1). So never call this inside a transaction: a rollback would leave a charge with no order.
 * - Counter: the order is born paid and delivered, and the sale leaves the stock at once, below zero if need be.
 *
 * The same submit twice (a double click, a retry) places one order and gives back the same charge. The reservation outlives
 * the Pix, so a payment made in the last second still finds its stock (ADR 2).
 */
final readonly class PlaceOrder
{
    public const int MINUTES_TO_PAY = 30;

    /**
     * Of one product in one order.
     */
    public const int MAX_QUANTITY = 100_000;

    /**
     * How much longer than the Pix the stock is held (ADR 2, decided 2026-12-31).
     */
    public const int RESERVATION_SLACK_MINUTES = 10;

    public function __construct(
        private FindProductsForSale $products,
        private OrderNumbers $numbers,
        private ReserveStock $reserve,
        private SellWithoutReservation $sell,
        private CreateCharge $charge,
        private RecordManualPayment $recordPayment,
        private FindOrderCharges $charges,
    ) {}

    /**
     * @throws InvalidArgumentException when the data makes no order: a bad id or ZIP code, shipping at the counter, a payment method the channel does not take or a site order without the
     *                                  total the customer saw
     * @throws OrderIsEmpty|OrderQuantityRefused
     * @throws CustomerAccountRequired when a site order has no customer
     * @throws TextIsBlank when the buyer has no name
     * @throws TextIsTooLong
     * @throws ProductsUnavailable when a product is not for sale
     * @throws PriceChanged when the total is not the one the customer saw
     * @throws InsufficientStock when the site or WhatsApp asks for more than is available
     * @throws OrderAlreadyPlaced when the id belongs to an order with other data
     * @throws OrderAlreadyPaid when the same online order is submitted again after being paid
     * @throws PaymentWindowClosed when the same online order is submitted again after its time to pay
     * @throws NoPaymentProvider when no provider is bound; the order stays, waiting for payment
     */
    public function handle(PlaceOrderData $data): PlacedOrderData
    {
        $orderId = Str::lower($data->orderId);
        $quantities = $this->quantities($data);
        $this->assertMakesAnOrder($data);

        $order = $this->find($orderId) ?? $this->storeOnce($orderId, $data, $quantities);
        $charges = $this->charges->handle($orderId);
        $this->assertSameOrder($order, $data, $quantities, $charges);

        $charge = $data->channel->isPos()
            ? $charges[0]
            : $this->openCharge($order, $data);

        return new PlacedOrderData(OrderData::fromModel($order), $charge);
    }

    private function find(string $orderId): ?Order
    {
        return Order::query()->with('items')->find($orderId);
    }

    /**
     * Two submits at the same time both find no order; the second to save it finds the id taken and uses the first's.
     *
     * @param  array<string, int>  $quantities
     */
    private function storeOnce(string $orderId, PlaceOrderData $data, array $quantities): Order
    {
        try {
            return DB::transaction(fn (): Order => $this->store($orderId, $data, $quantities));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            return $this->find($orderId) ?? throw $uniqueConstraintViolationException;
        }
    }

    /**
     * @param  array<string, int>  $quantities
     */
    private function store(string $orderId, PlaceOrderData $data, array $quantities): Order
    {
        $products = $this->products->handle(array_keys($quantities));
        $missing = array_values(array_diff(array_keys($quantities), array_keys($products)));
        throw_if($missing !== [], ProductsUnavailable::class, $missing);

        $isCounter = $data->channel->isPos();
        $zero = Money::zero(MoneyCast::CURRENCY);
        $subtotal = $zero;

        foreach ($quantities as $productId => $quantity) {
            $subtotal = $subtotal->plus($products[$productId]->salePrice->multipliedBy($quantity));
        }

        $total = $subtotal->plus($data->shipping->cost ?? $zero);
        throw_if($data->expectedTotal?->isEqualTo($total) === false, PriceChanged::class, $data->expectedTotal, $total);

        $order = new Order([
            'number' => $this->numbers->next(),
            'payment_status' => $isCounter ? OrderPaymentStatus::Paid : OrderPaymentStatus::Pending,
            'fulfillment_status' => $isCounter ? FulfillmentStatus::Delivered : FulfillmentStatus::Pending,
            ...$this->snapshot($data),
            'subtotal_cents' => $subtotal,
            'discount_cents' => $zero,
            'total_cents' => $total,
            'paid_at' => $isCounter ? now() : null,
            'stock_taken_at' => $isCounter ? now() : null,
            'delivered_at' => $isCounter ? now() : null,
        ]);
        $order->id = $orderId;
        $order->save();

        foreach ($quantities as $productId => $quantity) {
            $this->addLine($order, $products[$productId], $quantity);
        }

        $order->recordStatus(OrderStatusKind::Payment, null, $order->payment_status->value, $data->sellerId);
        $order->recordStatus(OrderStatusKind::Fulfillment, null, $order->fulfillment_status->value, $data->sellerId);

        $items = array_map(
            fn (string $productId, int $quantity): StockItemData => new StockItemData($productId, $quantity),
            array_keys($quantities),
            array_values($quantities),
        );

        if ($isCounter) {
            $this->sell->handle(new SellStockData($orderId, $items, $data->sellerId));
            $this->recordPayment->handle(new RecordManualPaymentData($orderId, $order->total_cents, $data->paymentMethod));
        } else {
            $this->reserve->handle(new ReserveStockData($orderId, $items, $this->payUntil($order)->addMinutes(self::RESERVATION_SLACK_MINUTES)));
        }

        return $order->load('items');
    }

    /**
     * What the order copies from who asked for it: the buyer, the seller and where it goes.
     *
     * @return array<string, mixed>
     */
    private function snapshot(PlaceOrderData $data): array
    {
        return [
            'channel' => $data->channel,
            'delivery_method' => $data->shipping instanceof ShippingData ? DeliveryMethod::Delivery : DeliveryMethod::Pickup,
            'customer_id' => $data->buyer->customerId,
            'seller_id' => $data->sellerId,
            'customer_name' => DomainText::required('customer_name', $data->buyer->name),
            'customer_email' => DomainText::optional('customer_email', $data->buyer->email),
            'customer_phone' => DomainText::optional('customer_phone', $data->buyer->phone),
            'shipping_zip_code' => $data->shipping instanceof ShippingData ? $this->zipCode($data->shipping->zipCode) : null,
            'shipping_street' => $data->shipping instanceof ShippingData ? DomainText::required('shipping_street', $data->shipping->street) : null,
            'shipping_number' => $data->shipping instanceof ShippingData ? DomainText::required('shipping_number', $data->shipping->number) : null,
            'shipping_complement' => DomainText::optional('shipping_complement', $data->shipping?->complement),
            'shipping_district' => $data->shipping instanceof ShippingData ? DomainText::required('shipping_district', $data->shipping->district) : null,
            'shipping_city' => $data->shipping instanceof ShippingData ? DomainText::required('shipping_city', $data->shipping->city) : null,
            'shipping_state' => $data->shipping?->state->value,
            'shipping_method' => DomainText::optional('shipping_method', $data->shipping?->method),
            'shipping_cents' => $data->shipping->cost ?? Money::zero(MoneyCast::CURRENCY),
        ];
    }

    private function addLine(Order $order, ProductData $product, int $quantity): void
    {
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'quantity' => $quantity,
            'unit_price_cents' => $product->salePrice,
            'discount_cents' => Money::zero(MoneyCast::CURRENCY),
            'total_cents' => $product->salePrice->multipliedBy($quantity),
            'product_snapshot' => [
                'barcode' => $product->barcode,
                'description' => $product->description,
                'price_cents' => $product->price->getMinorAmount()->toInt(),
                'promo_price_cents' => $product->promoPrice?->getMinorAmount()->toInt(),
                'thumbnail_url' => $product->thumbnailUrl,
                'attributes' => array_map(
                    fn (ProductAttributeData $attribute): array => ['attribute' => $attribute->attribute, 'value' => $attribute->value],
                    $product->attributes,
                ),
            ],
        ]);
    }

    /**
     * Counted from the creation of the order, so a repeated submit asks for the same expiry and gets the same charge.
     */
    private function openCharge(Order $order, PlaceOrderData $data): ChargeData
    {
        $payUntil = $this->payUntil($order);
        throw_if($order->cancelled_at !== null || $payUntil->isPast(), PaymentWindowClosed::class, $order->id);

        return $this->charge->handle(new CreateChargeData(
            orderId: $order->id,
            amount: $order->total_cents,
            method: $data->paymentMethod,
            expiresAt: $data->paymentMethod->isPix() ? $payUntil : null,
            description: "Pedido {$order->number}",
        ));
    }

    private function payUntil(Order $order): CarbonImmutable
    {
        return CarbonImmutable::instance($order->created_at ?? now())->addMinutes(self::MINUTES_TO_PAY);
    }

    /**
     * The cart by product, in its order; a product in two lines becomes one.
     *
     * @return array<string, int>
     */
    private function quantities(PlaceOrderData $data): array
    {
        throw_if($data->items === [], OrderIsEmpty::class);

        $quantities = [];
        foreach ($data->items as $item) {
            $productId = Str::lower($item->productId);
            $quantity = ($quantities[$productId] ?? 0) + $item->quantity;
            throw_if($item->quantity < 1 || $quantity > self::MAX_QUANTITY, OrderQuantityRefused::class, $productId, $item->quantity, self::MAX_QUANTITY);
            $quantities[$productId] = $quantity;
        }

        return $quantities;
    }

    private function assertMakesAnOrder(PlaceOrderData $data): void
    {
        throw_unless(Str::isUuid($data->orderId), InvalidArgumentException::class, 'The order id must be a UUID.');

        if ($data->channel->isPos()) {
            throw_if($data->shipping instanceof ShippingData, InvalidArgumentException::class, 'A counter order is taken home at once: it has no shipping.');

            return;
        }

        throw_if($data->channel->isWeb() && $data->buyer->customerId === null, CustomerAccountRequired::class, $data->orderId);
        throw_if($data->channel->isWeb() && ! $data->expectedTotal instanceof Money, InvalidArgumentException::class, 'A site order needs the total the customer saw.');
        throw_unless($data->paymentMethod->canBeChargedByProvider(), InvalidArgumentException::class, "An online order cannot be paid with {$data->paymentMethod->value}.");

        if ($data->shipping instanceof ShippingData) {
            throw_if($data->shipping->cost->isNegative(), InvalidArgumentException::class, 'The shipping cost cannot be negative.');
            throw_unless(mb_strlen($this->zipCode($data->shipping->zipCode)) === 8, InvalidArgumentException::class, 'A ZIP code has 8 digits.');
        }
    }

    private function zipCode(string $typed): string
    {
        return (string) preg_replace('/\D/', '', $typed);
    }

    /**
     * A submit with anything changed (the cart, the address, the payment method) is not a repeat: it is refused instead of
     * giving back the old order as if the change had been taken.
     *
     * @param  array<string, int>  $quantities
     * @param  list<ChargeData>  $charges
     */
    private function assertSameOrder(Order $order, PlaceOrderData $data, array $quantities, array $charges): void
    {
        $placed = $order->items->mapWithKeys(fn (OrderItem $item): array => [$item->product_id => $item->quantity])->all();
        ksort($placed, SORT_STRING);
        ksort($quantities, SORT_STRING);

        $isSame = $placed === $quantities
            && ! (clone $order)->fill($this->snapshot($data))->isDirty()
            && array_all($charges, fn (ChargeData $charge): bool => $charge->method === $data->paymentMethod);

        throw_unless($isSame, OrderAlreadyPlaced::class, $order->id);
    }
}
