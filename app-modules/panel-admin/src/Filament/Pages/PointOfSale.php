<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Pages;

use App\Casts\MoneyCast;
use BackedEnum;
use Brick\Money\Money;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Override;
use Vevey\Catalog\Models\Product;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\DTOs\BuyerData;
use Vevey\Orders\DTOs\PlaceOrderData;
use Vevey\Orders\DTOs\PlaceOrderItemData;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Exceptions\OrderAlreadyPlaced;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;
use Vevey\PanelAdmin\Support\Reais;
use Vevey\Payments\Enums\PaymentMethod;

/**
 * "Balcão" (ADR 5): the customer pays and takes the goods now. The order id is made when the screen opens and changes only after a
 * sale, so the same sale sent twice is recorded once. Prices are the catalog's; the seller is whoever is logged in.
 *
 * @property-read Schema $form
 */
final class PointOfSale extends Page
{
    private const int SEARCH_LIMIT = 20;

    #[Locked]
    public string $orderId = '';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static ?string $slug = 'point-of-sale';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 1;

    #[Override]
    public static function canAccess(): bool
    {
        return Gate::allows('create', Order::class);
    }

    #[Override]
    public static function getNavigationLabel(): string
    {
        return __('panel-admin::orders.pos.label');
    }

    #[Override]
    public static function getNavigationGroup(): string
    {
        return __('panel-admin::orders.navigation_group');
    }

    #[Override]
    public function getTitle(): string
    {
        return __('panel-admin::orders.pos.title');
    }

    public function mount(): void
    {
        $this->startSale();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('panel-admin::orders.sections.items'))
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->schema([
                                Select::make('product_id')
                                    ->label(__('panel-admin::orders.fields.product'))
                                    ->placeholder(__('panel-admin::orders.pos.search'))
                                    ->searchable()
                                    ->getSearchResultsUsing($this->searchProducts(...))
                                    ->getOptionLabelUsing(fn (?string $value): ?string => ($product = Product::query()->active()->find($value)) instanceof Product ? $this->label($product) : null)
                                    ->live()
                                    ->distinct()
                                    ->required()
                                    ->columnSpan(3),
                                TextInput::make('quantity')
                                    ->label(__('panel-admin::orders.fields.quantity'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(100_000)
                                    ->default(1)
                                    ->live(onBlur: true)
                                    ->required(),
                            ])
                            ->columns(4)
                            ->minItems(1)
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->addActionLabel(__('panel-admin::inventory.add_item')),
                        TextEntry::make('total')
                            ->label(__('panel-admin::orders.fields.total'))
                            ->state(fn (Get $get): string => Reais::format($this->total($get('items'))))
                            ->size(TextSize::Large)
                            ->weight(FontWeight::Bold),
                    ]),
                Section::make(__('panel-admin::orders.sections.payment'))
                    ->schema([
                        Radio::make('payment_method')
                            ->label(__('panel-admin::orders.fields.payment'))
                            ->options(collect(PaymentMethod::cases())->mapWithKeys(fn (PaymentMethod $method): array => [$method->value => $method->getLabel()])->all())
                            ->inline()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('customer_name')
                            ->label(__('panel-admin::orders.fields.customer_name'))
                            ->default(__('panel-admin::orders.pos.walk_in'))
                            ->maxLength(255)
                            ->required(),
                        TextInput::make('customer_phone')
                            ->label(__('panel-admin::orders.fields.customer_phone'))
                            ->tel()
                            ->maxLength(30),
                    ])
                    ->columns(2),
            ]);
    }

    #[Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('sell')
                ->footer([
                    Actions::make([
                        Action::make('sell')
                            ->label(__('panel-admin::orders.pos.sell'))
                            ->icon(Heroicon::OutlinedCheck)
                            ->submit('sell'),
                    ]),
                ]),
        ]);
    }

    public function sell(PlaceOrder $placeOrder): void
    {
        abort_unless(self::canAccess(), 403);

        /** @var array{items: array<array-key, array{product_id: string, quantity: int|string}>, payment_method: string, customer_name: string, customer_phone: string|null} $data */
        $data = $this->form->getState();

        try {
            $order = $placeOrder->handle(new PlaceOrderData(
                orderId: $this->orderId,
                channel: OrderChannel::Pos,
                paymentMethod: PaymentMethod::from($data['payment_method']),
                buyer: new BuyerData($data['customer_name'], phone: $data['customer_phone'] ?: null),
                items: array_values(array_map(
                    static fn (array $item): PlaceOrderItemData => new PlaceOrderItemData($item['product_id'], (int) $item['quantity']),
                    $data['items'],
                )),
                sellerId: Auth::user()?->id,
            ))->order;
        } catch (OrderAlreadyPlaced) {
            // The first submit was recorded but its answer never got here, and the form was changed since.
            Notification::make()
                ->warning()
                ->title(__('panel-admin::orders.pos.already_recorded'))
                ->body(__('panel-admin::orders.pos.already_recorded_body'))
                ->persistent()
                ->actions([$this->seeOrder($this->orderId)])
                ->send();
            $this->startSale();

            return;
        } catch (DomainException|InvalidArgumentException) {
            Notification::make()->danger()->title(__('panel-admin::orders.pos.refused'))->body(__('panel-admin::orders.pos.refused_body'))->persistent()->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__('panel-admin::orders.pos.done', ['number' => $order->number, 'total' => Reais::format($order->total)]))
            ->actions([$this->seeOrder($order->id)])
            ->send();

        $this->startSale();
    }

    private function seeOrder(string $orderId): Action
    {
        return Action::make('view')
            ->label(__('panel-admin::orders.see_order'))
            ->url(OrderResource::getUrl('view', ['record' => $orderId]));
    }

    private function startSale(): void
    {
        $this->orderId = (string) Str::uuid7();
        $this->form->fill();
    }

    /**
     * Any part of the SKU or name, with or without accents, or the whole barcode (a scanner types it). Compared here and not
     * in SQL: the product search only finds whole words (ADR 6), and the counter types "brig".
     *
     * @return array<string, string>
     */
    private function searchProducts(string $search): array
    {
        $term = $this->plain($search);

        return Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'sku', 'barcode', 'name', 'price_cents', 'promo_price_cents'])
            ->filter(fn (Product $product): bool => $product->barcode === mb_trim($search) || str_contains($this->plain("{$product->sku} {$product->name}"), $term))
            ->take(self::SEARCH_LIMIT)
            ->mapWithKeys(fn (Product $product): array => [$product->id => $this->label($product)])
            ->all();
    }

    private function plain(string $text): string
    {
        return Str::lower(Str::ascii(mb_trim($text)));
    }

    private function label(Product $product): string
    {
        return "{$product->sku} — {$product->name} — " . Reais::format($product->sale_price);
    }

    /**
     * What the sale costs so far, for the screen. What is charged is worked out again by PlaceOrder.
     */
    private function total(mixed $items): Money
    {
        $total = Money::zero(MoneyCast::CURRENCY);
        $quantities = [];

        foreach (is_array($items) ? $items : [] as $item) {
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100_000]]);

            if (is_string($item['product_id'] ?? null) && Str::isUuid($item['product_id']) && $quantity !== false) {
                $quantities[$item['product_id']] = ($quantities[$item['product_id']] ?? 0) + $quantity;
            }
        }

        foreach (Product::query()->active()->findMany(array_keys($quantities)) as $product) {
            $total = $total->plus($product->sale_price->multipliedBy($quantities[$product->id]));
        }

        return $total;
    }
}
