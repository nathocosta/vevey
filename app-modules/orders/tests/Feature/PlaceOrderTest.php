<?php

declare(strict_types=1);

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use App\Models\User;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Models\Customer;
use Vevey\Inventory\Exceptions\InsufficientStock;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\DTOs\BuyerData;
use Vevey\Orders\DTOs\PlacedOrderData;
use Vevey\Orders\DTOs\PlaceOrderData;
use Vevey\Orders\DTOs\PlaceOrderItemData;
use Vevey\Orders\DTOs\ShippingData;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Exceptions\CustomerAccountRequired;
use Vevey\Orders\Exceptions\OrderAlreadyPlaced;
use Vevey\Orders\Exceptions\OrderIsEmpty;
use Vevey\Orders\Exceptions\OrderQuantityRefused;
use Vevey\Orders\Exceptions\PaymentWindowClosed;
use Vevey\Orders\Exceptions\PriceChanged;
use Vevey\Orders\Exceptions\ProductsUnavailable;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Payments\Tests\Support\ForwardingGateway;
use Vevey\Shared\Tests\Support\Outbox;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\travel;
use function Pest\Laravel\travelTo;

/**
 * A product with this much stock, for sale at this price.
 */
function productInStock(int $quantity, int $cents = 1000): Product
{
    $product = Product::factory()->create(['price_cents' => brl($cents), 'promo_price_cents' => null]);

    if ($quantity > 0) {
        Stock::receive($product->id, $quantity);
    }

    return $product;
}

/**
 * @param  array<string, int>  $cart  quantity by product id
 */
function cart(
    array $cart,
    OrderChannel $channel = OrderChannel::Web,
    PaymentMethod $method = PaymentMethod::Pix,
    ?string $orderId = null,
    ?ShippingData $shipping = null,
    ?BuyerData $buyer = null,
    ?string $sellerId = null,
    ?Money $expectedTotal = null,
): PlaceOrderData {
    return new PlaceOrderData(
        orderId: $orderId ?? (string) Str::uuid7(),
        channel: $channel,
        paymentMethod: $method,
        buyer: $buyer ?? new BuyerData('Maria Souza', 'maria@example.com', '+5511987654321', $channel->isWeb() ? signedIn()->id : null),
        items: array_map(fn (string $id, int $quantity): PlaceOrderItemData => new PlaceOrderItemData($id, $quantity), array_keys($cart), array_values($cart)),
        shipping: $shipping,
        sellerId: $sellerId,
        expectedTotal: $expectedTotal ?? totalOnScreen($cart, $shipping),
    );
}

/**
 * The same customer in the whole test, so the same cart twice is the same order.
 */
function signedIn(): Customer
{
    return Customer::query()->firstWhere('email', 'signed-in@example.com') ?? Customer::factory()->create(['email' => 'signed-in@example.com']);
}

/**
 * What the customer sees: the catalog's prices now, plus the shipping.
 *
 * @param  array<string, int>  $cart  quantity by product id
 */
function totalOnScreen(array $cart, ?ShippingData $shipping): Money
{
    return Product::query()
        ->findMany(array_filter(array_keys($cart), Str::isUuid(...)))
        ->reduce(fn (Money $total, Product $product): Money => $total->plus($product->sale_price->multipliedBy($cart[$product->id])), $shipping->cost ?? brl(0));
}

function place(PlaceOrderData $data): PlacedOrderData
{
    return resolve(PlaceOrder::class)->handle($data);
}

function toSantoAndre(int $cents = 1890, string $number = '100', string $zipCode = '09010-000'): ShippingData
{
    return new ShippingData(brl($cents), $zipCode, 'Rua das Flores', $number, 'Centro', 'Santo André', BrazilianState::SaoPaulo, method: 'Entrega própria');
}

test('a site order is saved waiting for payment, holds its stock and comes back with the Pix', function (): void {
    travelTo(CarbonImmutable::parse('2026-12-31 14:00:00'));
    $brigadeiro = productInStock(20);
    $balloon = productInStock(5, 2550);
    $customer = Customer::factory()->create();

    $placed = place(cart(
        [$brigadeiro->id => 3, $balloon->id => 1],
        shipping: toSantoAndre(),
        buyer: new BuyerData('  Maria Souza ', 'maria@example.com', '+5511987654321', $customer->id),
    ));

    $order = Order::query()->with('items')->sole();
    expect($order->id)->toBe($placed->order->id)
        ->and($order->number)->toBe('VV-2026-000001')
        ->and($order->channel->isWeb())->toBeTrue()
        ->and($order->payment_status->isPending())->toBeTrue()
        ->and($order->fulfillment_status->isPending())->toBeTrue()
        ->and($order->delivery_method->isDelivery())->toBeTrue()
        ->and($order->customer_id)->toBe($customer->id)
        ->and($order->customer_name)->toBe('Maria Souza')
        ->and($order->shipping_zip_code)->toBe('09010000')
        ->and($order->shipping_state)->toBe('SP')
        ->and($order->subtotal_cents->isEqualTo(brl(5550)))->toBeTrue()
        ->and($order->total_cents->isEqualTo(brl(7440)))->toBeTrue()
        ->and($order->paid_at)->toBeNull()
        ->and($order->items->pluck('quantity', 'product_id')->all())->toEqual([$brigadeiro->id => 3, $balloon->id => 1]);

    expect($placed->charge->status->isPending())->toBeTrue()
        ->and($placed->charge->pixCode)->not->toBeNull()
        ->and($placed->charge->amount->isEqualTo(brl(7440)))->toBeTrue()
        ->and($placed->charge->expiresAt?->format('H:i'))->toBe('14:30')
        ->and(Stock::availability($brigadeiro->id)->available)->toBe(17)
        ->and(Stock::availability($brigadeiro->id)->onHand)->toBe(20)
        ->and(StockReservation::query()->where('product_id', $brigadeiro->id)->sole()->expires_at->format('H:i'))->toBe('14:40');
});

test('a counter order is born paid and delivered, and leaves the stock at once even below zero', function (): void {
    $product = productInStock(1);
    $seller = User::factory()->create();

    $placed = place(cart([$product->id => 3], OrderChannel::Pos, PaymentMethod::Cash, sellerId: $seller->id));

    $order = Order::query()->sole();
    expect($order->payment_status->isPaid())->toBeTrue()
        ->and($order->fulfillment_status->isDelivered())->toBeTrue()
        ->and($order->delivery_method->isPickup())->toBeTrue()
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->delivered_at)->not->toBeNull()
        ->and($order->seller_id)->toBe($seller->id)
        ->and($placed->charge->status->isPaid())->toBeTrue()
        ->and($placed->charge->method->isCash())->toBeTrue()
        ->and(Stock::level($product->id)->on_hand)->toBe(-2);
    assertDatabaseCount('stock_reservations', 0);
    Outbox::assertPublished(PaymentConfirmed::class, fn (PaymentConfirmed $event): bool => $event->orderId === $order->id);
});

test("the price charged is the catalog's, the promotional one included, and stays in the line", function (): void {
    $product = Product::factory()->onPromotion(brl(900))->create(['price_cents' => brl(1200), 'name' => 'Balão rose gold']);
    Stock::receive($product->id, 10);

    place(cart([$product->id => 2]));
    $product->update(['name' => 'Outro nome', 'price_cents' => brl(5000), 'promo_price_cents' => null]);

    $item = OrderItem::query()->sole();
    expect($item->name)->toBe('Balão rose gold')
        ->and($item->unit_price_cents->isEqualTo(brl(900)))->toBeTrue()
        ->and($item->total_cents->isEqualTo(brl(1800)))->toBeTrue()
        ->and($item->product_snapshot['price_cents'] ?? null)->toBe(1200);
});

test('the first statuses go to the history, with who made the sale', function (): void {
    $seller = User::factory()->create();

    place(cart([productInStock(1)->id => 1], OrderChannel::Pos, PaymentMethod::Cash, sellerId: $seller->id));

    $history = OrderStatusHistory::query()->orderBy('id')->get();
    expect($history->map(fn (OrderStatusHistory $line): array => [$line->kind->value, $line->from_status, $line->to_status, $line->user_id])->all())->toBe([
        ['payment', null, 'paid', $seller->id],
        ['fulfillment', null, 'delivered', $seller->id],
    ]);
});

test('without stock enough the site order does not exist: no order, number, reservation or charge', function (): void {
    $enough = productInStock(5);
    $short = productInStock(1);

    expect(fn (): PlacedOrderData => place(cart([$enough->id => 1, $short->id => 2])))->toThrow(InsufficientStock::class);

    foreach (['orders', 'order_items', 'order_status_histories', 'order_number_counters', 'stock_reservations', 'payments'] as $table) {
        assertDatabaseCount($table, 0);
    }
});

test('the charge is opened only after the order is committed', function (): void {
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        /** @var list<int> */
        public array $levels = [];

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            $this->levels[] = DB::transactionLevel();

            return parent::createCharge($data);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    $outside = DB::transactionLevel();

    place(cart([productInStock(1)->id => 1]));

    expect($gateway->levels)->toBe([$outside]);
});

test('a provider that does not answer leaves the order waiting, with a charge to resume', function (): void {
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            throw new RuntimeException('timeout');
        }
    });

    $placed = place(cart([productInStock(1)->id => 1]));

    expect($placed->charge->status->isPending())->toBeTrue()
        ->and($placed->charge->pixCode)->toBeNull();
    assertDatabaseCount('orders', 1);
});

test('the same submit twice places one order and gives back the same charge', function (OrderChannel $channel, PaymentMethod $method): void {
    $product = productInStock(10);
    $data = cart([$product->id => 2], $channel, $method, shipping: $channel->isPos() ? null : toSantoAndre());

    $first = place($data);
    travel(5)->minutes();
    $second = place($data);

    expect($second->order->number)->toBe($first->order->number)
        ->and($second->charge->paymentId)->toBe($first->charge->paymentId)
        ->and(Stock::availability($product->id)->available)->toBe(8);
    assertDatabaseCount('orders', 1);
    assertDatabaseCount('payments', 1);
    assertDatabaseCount('order_status_histories', 2);
})->with([
    'Pix on the site' => [OrderChannel::Web, PaymentMethod::Pix],
    'cash at the counter' => [OrderChannel::Pos, PaymentMethod::Cash],
]);

test('the same id with anything changed is refused, not answered with the old order', function (Closure $changed): void {
    $product = productInStock(10);
    $orderId = (string) Str::uuid7();
    place(cart([$product->id => 2], orderId: $orderId, shipping: toSantoAndre()));

    expect(fn (): PlacedOrderData => place($changed($product->id, $orderId)))->toThrow(OrderAlreadyPlaced::class);
    assertDatabaseCount('orders', 1);
    assertDatabaseCount('payments', 1);
})->with([
    'quantity' => [fn (string $product, string $id): PlaceOrderData => cart([$product => 3], orderId: $id, shipping: toSantoAndre())],
    'address' => [fn (string $product, string $id): PlaceOrderData => cart([$product => 2], orderId: $id, shipping: toSantoAndre(number: '200'))],
    'shipping cost' => [fn (string $product, string $id): PlaceOrderData => cart([$product => 2], orderId: $id, shipping: toSantoAndre(990))],
    'buyer' => [fn (string $product, string $id): PlaceOrderData => cart([$product => 2], orderId: $id, shipping: toSantoAndre(), buyer: new BuyerData('Outra pessoa', customerId: signedIn()->id))],
    'payment method' => [fn (string $product, string $id): PlaceOrderData => cart([$product => 2], method: PaymentMethod::CreditCard, orderId: $id, shipping: toSantoAndre())],
]);

test('two submits at the same time meet at the id, and the second does not place another order', function (): void {
    config(['database.connections.first_submit' => config('database.connections.' . DB::getDefaultConnection())]);
    $data = cart([productInStock(5)->id => 1]);
    // The first submit commits between the second one looking for the order and saving it.
    Order::creating(function () use ($data): void {
        $first = Order::factory()->make()->setConnection('first_submit');
        $first->id = $data->orderId;
        $first->saveQuietly();
    });

    try {
        expect(fn (): PlacedOrderData => place($data))->toThrow(OrderAlreadyPlaced::class);
        assertDatabaseCount('stock_reservations', 0);
    } finally {
        DB::connection('first_submit')->table('orders')->where('id', $data->orderId)->delete();
        DB::purge('first_submit');
    }
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('after its time to pay the same submit opens no charge, because the stock may be gone', function (): void {
    $data = cart([productInStock(5)->id => 1]);
    place($data);

    travel(PlaceOrder::MINUTES_TO_PAY + 1)->minutes();

    expect(fn (): PlacedOrderData => place($data))->toThrow(PaymentWindowClosed::class);
    expect(Payment::query()->count())->toBe(1);
});

test('a product that is not for sale refuses the order and says which one', function (): void {
    $active = productInStock(5);
    $inactive = Product::factory()->create(['is_active' => false]);

    try {
        place(cart([$active->id => 1, $inactive->id => 1, 'not-a-product' => 1]));
        $missing = [];
    } catch (ProductsUnavailable $productsUnavailable) {
        $missing = $productsUnavailable->productIds;
    }

    expect($missing)->toBe([$inactive->id, 'not-a-product']);
    assertDatabaseCount('orders', 0);
});

test('data that makes no order is refused before anything is saved', function (Closure $data, string $refusal): void {
    $product = productInStock(5)->id;

    expect(fn (): PlacedOrderData => place($data($product)))->toThrow($refusal);
    assertDatabaseCount('orders', 0);
})->with([
    'no items' => [fn (string $product): PlaceOrderData => cart([]), OrderIsEmpty::class],
    'no units' => [fn (string $product): PlaceOrderData => cart([$product => 0]), OrderQuantityRefused::class],
    'a typing mistake' => [fn (string $product): PlaceOrderData => cart([$product => PlaceOrder::MAX_QUANTITY + 1]), OrderQuantityRefused::class],
    'bad id' => [fn (string $product): PlaceOrderData => cart([$product => 1], orderId: 'abc'), InvalidArgumentException::class],
    'no name' => [fn (string $product): PlaceOrderData => cart([$product => 1], buyer: new BuyerData('  ', customerId: signedIn()->id)), TextIsBlank::class],
    'name too long' => [fn (string $product): PlaceOrderData => cart([$product => 1], buyer: new BuyerData(str_repeat('a', 256), customerId: signedIn()->id)), TextIsTooLong::class],
    'nobody signed in on the site' => [fn (string $product): PlaceOrderData => cart([$product => 1], buyer: new BuyerData('Maria Souza', 'maria@example.com')), CustomerAccountRequired::class],
    'cash on the site' => [fn (string $product): PlaceOrderData => cart([$product => 1], method: PaymentMethod::Cash), InvalidArgumentException::class],
    'shipping at the counter' => [fn (string $product): PlaceOrderData => cart([$product => 1], OrderChannel::Pos, PaymentMethod::Cash, shipping: toSantoAndre()), InvalidArgumentException::class],
    'short ZIP code' => [fn (string $product): PlaceOrderData => cart([$product => 1], shipping: toSantoAndre(zipCode: '0901')), InvalidArgumentException::class],
    'negative shipping' => [fn (string $product): PlaceOrderData => cart([$product => 1], shipping: toSantoAndre(-1)), InvalidArgumentException::class],
]);

test('numbers follow each other and start over every year', function (): void {
    $product = productInStock(10);
    travelTo(CarbonImmutable::parse('2026-12-31 23:50:00'));
    $numbers = [place(cart([$product->id => 1]))->order->number, place(cart([$product->id => 1]))->order->number];

    travelTo(CarbonImmutable::parse('2027-01-01 00:10:00'));
    $numbers[] = place(cart([$product->id => 1]))->order->number;

    expect($numbers)->toBe(['VV-2026-000001', 'VV-2026-000002', 'VV-2027-000001']);
});

test('a price changed since the customer saw it refuses the order with the new total, and confirming it goes through', function (int $newPrice): void {
    $product = productInStock(10);
    $seen = cart([$product->id => 2], shipping: toSantoAndre());
    $product->update(['price_cents' => brl($newPrice)]);

    expect(fn (): PlacedOrderData => place($seen))->toThrow(function (PriceChanged $exception) use ($newPrice): void {
        expect($exception->currentTotal->isEqualTo(brl($newPrice * 2 + 1890)))->toBeTrue();
    });
    assertDatabaseCount('orders', 0);
    assertDatabaseCount('payments', 0);
    expect(Stock::availability($product->id)->available)->toBe(10);

    $placed = place(cart([$product->id => 2], orderId: $seen->orderId, shipping: toSantoAndre()));
    expect($placed->charge->amount->isEqualTo(brl($newPrice * 2 + 1890)))->toBeTrue();
})->with(['more expensive' => 1200, 'cheaper' => 800]);

test('the same submit again gives back the order even if the price changed after it was placed', function (): void {
    $product = productInStock(10);
    $data = cart([$product->id => 2]);
    $placed = place($data);
    $product->update(['price_cents' => brl(1500)]);

    expect(place($data)->charge->paymentId)->toBe($placed->charge->paymentId);
});

test('a site order without the total the customer saw is refused', function (): void {
    $data = new PlaceOrderData((string) Str::uuid7(), OrderChannel::Web, PaymentMethod::Pix, new BuyerData('Maria Souza', customerId: signedIn()->id), [new PlaceOrderItemData(productInStock(1)->id, 1)]);

    expect(fn (): PlacedOrderData => place($data))->toThrow(InvalidArgumentException::class);
});
