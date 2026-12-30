<?php

declare(strict_types=1);

namespace Vevey\Payments\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Vevey\Payments\Actions\StorePaymentEvent;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Exceptions\InvalidWebhookPayload;
use Vevey\Payments\Exceptions\InvalidWebhookSignature;
use Vevey\Payments\Jobs\ProcessPaymentEventJob;
use Vevey\Payments\Models\PaymentEvent;

/**
 * The provider's notice that something changed (decided 2026-12-20). It is stored and the work goes to the queue, so
 * the provider gets its 200 at once; a repeated notice also gets 200 and is not processed again. Only the bound
 * provider is accepted (404 otherwise, also when no provider is bound yet, as in production before an integration) and a
 * bad signature is refused (401) with nothing stored, as is a signed notice that cannot be read (400). A signed notice
 * about no charge gets 200 and is ignored.
 */
final class PaymentWebhookController
{
    public function __invoke(Request $request, string $provider): Response
    {
        abort_unless(app()->bound(PaymentGateway::class), 404);
        abort_unless(PaymentProvider::tryFrom($provider) === resolve(PaymentGateway::class)->provider(), 404);

        try {
            $event = resolve(StorePaymentEvent::class)->handle($request->getContent(), $request->headers->all());
        } catch (InvalidWebhookSignature) {
            abort(401);
        } catch (InvalidWebhookPayload) {
            abort(400);
        }

        if ($event instanceof PaymentEvent) {
            dispatch(new ProcessPaymentEventJob($event->id));
        }

        return response()->noContent(200);
    }
}
