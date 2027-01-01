<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Checkout\Http\Requests;

use App\Casts\MoneyCast;
use App\Support\DomainText;
use Brick\Money\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Vevey\Customers\Enums\ContactType;
use Vevey\Orders\DTOs\BuyerData;
use Vevey\Orders\DTOs\PlaceOrderData;
use Vevey\Orders\DTOs\PlaceOrderItemData;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Shared\Support\ContactRule;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;
use Vevey\Payments\Enums\PaymentMethod;

final class PlaceSiteOrderRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'uuid'],
            'expected_total_cents' => ['required', 'integer', 'min:0'],
            'name' => ['required', 'string', 'max:' . DomainText::MAX],
            'phone' => ['required', 'string', 'max:30', new ContactRule(ContactType::Phone)],
            'email' => ['nullable', 'string', 'max:' . DomainText::MAX, new ContactRule(ContactType::Email)],
        ];
    }

    public function orderId(): string
    {
        return Str::lower($this->safe()->string('order_id')->toString());
    }

    /**
     * For now the store takes Pix and pickup only: a card needs the provider's form and a delivery needs its price, and
     * neither is decided (ADR 1 and 8).
     */
    public function toDto(Cart $cart): PlaceOrderData
    {
        $input = $this->safe();
        $email = $input->string('email')->toString();
        $items = [];

        foreach ($cart->quantities() as $productId => $quantity) {
            $items[] = new PlaceOrderItemData($productId, $quantity);
        }

        return new PlaceOrderData(
            orderId: $this->orderId(),
            channel: OrderChannel::Web,
            paymentMethod: PaymentMethod::Pix,
            buyer: new BuyerData(
                name: $input->string('name')->toString(),
                email: $email === '' ? null : ContactType::Email->normalize($email),
                phone: ContactType::Phone->normalize($input->string('phone')->toString()),
                customerId: CurrentCustomer::getOrFail()->id,
            ),
            items: $items,
            expectedTotal: Money::ofMinor($input->integer('expected_total_cents'), MoneyCast::CURRENCY),
        );
    }
}
