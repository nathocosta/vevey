<?php

declare(strict_types=1);

namespace Vevey\Payments\Console\Commands;

use DateTimeInterface;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Vevey\Payments\Actions\CancelCharge;
use Vevey\Payments\Actions\OpenChargeAtProvider;
use Vevey\Payments\Actions\SendRefundToProvider;
use Vevey\Payments\Actions\SyncPaymentWithProvider;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\RefundData;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Payments\Support\PaymentTransitions;

/**
 * The safety net for every conversation with the provider that did not end in an answer (decided 2026-12-20 and
 * 2026-12-30). Every five minutes, one payment at a time, only those of the bound provider, a provider error skipping
 * only that payment:
 *
 * - charges with no answer yet (pending, no provider id): sent again with the same id when the provider is idempotent
 *   and the charge has not expired, for up to a day, and cancelled at once when the order asked to cancel them;
 *   otherwise left for a person, raised after an hour; past its expiry (a day for a card) closed, as it moved no money;
 * - charges whose cancellation the provider did not take: cancelled again, for up to a day;
 * - pending charges past their expiry plus a grace, and charges with no expiry (a card) pending for a while, for up to
 *   a day: synchronised with the provider (many providers do not announce a Pix expiry, and a notice can be lost);
 * - refunds with no answer (pending, no provider id) whose time has come: sent again with the same id when the
 *   provider is idempotent, for up to a week; otherwise only queried, and raised for a person after an hour;
 * - provider payments with a refund still pending at the provider, for up to a week: synchronised; a refund the
 *   provider still keeps pending after the week is raised for a person (a card refund takes days, not weeks).
 *
 * Nothing here changes a status by itself, only the provider's answers do, except closing a charge never answered. What is still unanswered an hour late is
 * raised once as an error. Without a provider bound (production before an integration) it does nothing.
 */
final class ReconcilePaymentsCommand extends Command
{
    /**
     * Leaves room for the provider's own notice, arriving at the very moment the charge expires.
     */
    public const int GRACE_MINUTES = 2;

    /**
     * A charge with no expiry (a card) is asked about once it has been pending this long.
     */
    public const int UNEXPIRING_AFTER_MINUTES = 15;

    /**
     * A charge sent with no answer is sent again once this old, so it never races the first call.
     */
    public const int UNANSWERED_AFTER_MINUTES = 1;

    /**
     * Unanswered this long after it was due (or sent) points to something a person must look at: raised once.
     */
    public const int ALERT_AFTER_MINUTES = 60;

    /**
     * A charge is no longer asked about this long after it was due: the provider keeps it open, it was abandoned.
     */
    public const int STOP_AFTER_HOURS = 24;

    /**
     * A refund is asked about once it has been pending this long, for at most a week (a card refund can take days).
     */
    public const int REFUND_AFTER_MINUTES = 5;

    public const int REFUND_STOP_AFTER_DAYS = 7;

    protected $signature = 'payments:reconcile';

    protected $description = 'Ask the provider about overdue charges and pending refunds and record what it says';

    private int $checked = 0;

    private PaymentProvider $provider;

    public function handle(): int
    {
        if (! app()->bound(PaymentGateway::class)) {
            $this->info('Nenhum provedor de pagamento ligado.');

            return self::SUCCESS;
        }

        $this->provider = resolve(PaymentGateway::class)->provider();

        $this->closeUnansweredCharges();
        $this->resumeUnansweredCharges();
        $this->cancelAgain();
        $this->syncOverdueCharges();
        $this->resendUnansweredRefunds();
        $this->syncRefundingPayments();
        $this->raiseStaleRefunds();

        $this->info("{$this->checked} pagamento(s) consultado(s) no provedor.");

        return self::SUCCESS;
    }

    /**
     * A charge the provider never answered moved no money: the customer never saw its Pix code, and a card is only
     * confirmed by the customer with the provider's answer (decided 2026-12-30). Past its expiry, or a day for a card,
     * it is closed here, the one status written with no answer, so the order is not held by a charge nobody can pay.
     */
    private function closeUnansweredCharges(): void
    {
        $transitions = resolve(PaymentTransitions::class);

        Payment::query()
            ->where('provider', $this->provider)
            ->where('status', PaymentStatus::Pending)
            ->whereNull('provider_id')
            ->where(fn (Builder $query): Builder => $query
                ->where('expires_at', '<', now()->subMinutes(self::GRACE_MINUTES))
                ->orWhere(fn (Builder $query): Builder => $query->whereNull('expires_at')->where('created_at', '<', now()->subHours(self::STOP_AFTER_HOURS))))
            ->chunkById(50, function (Collection $payments) use ($transitions): void {
                foreach ($payments as $payment) {
                    DB::transaction(function () use ($payment, $transitions): void {
                        $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

                        if ($locked->status->isPending() && $locked->provider_id === null) {
                            $transitions->moveTo($locked, $locked->expires_at === null ? PaymentStatus::Failed : PaymentStatus::Expired);
                            Log::info('A charge the provider never answered was closed.', ['payment_id' => $locked->id, 'status' => $locked->status->value]);
                        }
                    });
                }
            });
    }

    /**
     * A cancellation the provider did not take is asked again: a card never expires, so it would stay payable for an
     * order already cancelled.
     */
    private function cancelAgain(): void
    {
        $cancel = resolve(CancelCharge::class);

        Payment::query()
            ->where('provider', $this->provider)
            ->where('status', PaymentStatus::Pending)
            ->whereNotNull('provider_id')
            ->where('cancel_requested_at', '<', now()->subMinutes(self::UNANSWERED_AFTER_MINUTES))
            ->where('cancel_requested_at', '>=', now()->subHours(self::STOP_AFTER_HOURS))
            ->chunkById(50, function (Collection $payments) use ($cancel): void {
                foreach ($payments as $payment) {
                    ++$this->checked;
                    $this->quietly($payment->id, fn (): ChargeData => $cancel->handle($payment->id));
                }
            });
    }

    private function resumeUnansweredCharges(): void
    {
        $open = resolve(OpenChargeAtProvider::class);
        $cancel = resolve(CancelCharge::class);

        Payment::query()
            ->where('provider', $this->provider)
            ->where('status', PaymentStatus::Pending)
            ->whereNull('provider_id')
            ->where('created_at', '<', now()->subMinutes(self::UNANSWERED_AFTER_MINUTES))
            ->where('created_at', '>=', now()->subHours(self::STOP_AFTER_HOURS))
            ->chunkById(50, function (Collection $payments) use ($open, $cancel): void {
                foreach ($payments as $payment) {
                    ++$this->checked;
                    $this->quietly($payment->id, fn (): ChargeData => $open->handle($payment->id, isRetry: true));
                    $payment->refresh();

                    if ($payment->provider_id !== null && $payment->cancel_requested_at !== null) {
                        $this->quietly($payment->id, fn (): ChargeData => $cancel->handle($payment->id));
                    }

                    if ($payment->provider_id === null && $payment->status->isPending() && $this->isLate($payment->created_at)) {
                        $this->raiseOnce("charge:{$payment->id}", 'Charge with no answer from the provider for an hour; a person must check it.', ['payment_id' => $payment->id]);
                    }
                }
            });
    }

    private function syncOverdueCharges(): void
    {
        $sync = resolve(SyncPaymentWithProvider::class);

        Payment::query()
            ->where('provider', $this->provider)
            ->overdue(now()->subMinutes(self::GRACE_MINUTES), now()->subMinutes(self::UNEXPIRING_AFTER_MINUTES), now()->subHours(self::STOP_AFTER_HOURS))
            ->chunkById(50, function (Collection $payments) use ($sync): void {
                foreach ($payments as $payment) {
                    ++$this->checked;
                    $charge = $this->quietly($payment->id, fn (): ChargeData => $sync->handle($payment->id));

                    if ($charge?->status->isPending() === true && $this->isLate($payment->expires_at ?? $payment->created_at)) {
                        $this->raiseOnce("overdue:{$payment->id}", 'Charge still pending at the provider long after its expiry.', ['payment_id' => $payment->id, 'expires_at' => $charge->expiresAt?->toIso8601String()]);
                    }
                }
            });
    }

    private function resendUnansweredRefunds(): void
    {
        $send = resolve(SendRefundToProvider::class);

        PaymentRefund::query()
            ->where('status', PaymentRefundStatus::Pending)
            ->whereNull('provider_refund_id')
            ->where('next_attempt_at', '<=', now())
            ->whereIn('payment_id', Payment::query()->select('id')->where('provider', $this->provider))
            ->where('created_at', '>=', now()->subDays(self::REFUND_STOP_AFTER_DAYS))
            ->chunkById(50, function (Collection $refunds) use ($send): void {
                foreach ($refunds as $refund) {
                    ++$this->checked;
                    $this->quietly($refund->payment_id, fn (): RefundData => $send->handle($refund->id, isRetry: true));
                    $refund->refresh();

                    if ($refund->status->isPending() && $refund->provider_refund_id === null && $this->isLate($refund->created_at)) {
                        $this->raiseOnce("refund:{$refund->id}", 'Refund with no answer from the provider for an hour; a person must check it.', ['payment_refund_id' => $refund->id]);
                    }
                }
            });
    }

    private function syncRefundingPayments(): void
    {
        $sync = resolve(SyncPaymentWithProvider::class);

        Payment::query()
            ->where('provider', $this->provider)
            ->refundingSince(now()->subMinutes(self::REFUND_AFTER_MINUTES), now()->subDays(self::REFUND_STOP_AFTER_DAYS))
            ->chunkById(50, function (Collection $payments) use ($sync): void {
                foreach ($payments as $payment) {
                    ++$this->checked;
                    $this->quietly($payment->id, fn (): ChargeData => $sync->handle($payment->id));
                }
            });
    }

    /**
     * A refund the provider took but still keeps pending once the sweep stops asking: a person must look at it.
     */
    private function raiseStaleRefunds(): void
    {
        PaymentRefund::query()
            ->where('status', PaymentRefundStatus::Pending)
            ->whereNotNull('provider_refund_id')
            ->where('created_at', '<', now()->subDays(self::REFUND_STOP_AFTER_DAYS))
            ->where('created_at', '>=', now()->subDays(self::REFUND_STOP_AFTER_DAYS + 1))
            ->whereIn('payment_id', Payment::query()->select('id')->where('provider', $this->provider))
            ->each(function (PaymentRefund $refund): void {
                $this->raiseOnce("stale-refund:{$refund->id}", 'Refund still pending at the provider after a week; a person must check it.', ['payment_refund_id' => $refund->id]);
            });
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $call
     * @return TResult|null
     */
    private function quietly(string $paymentId, callable $call): mixed
    {
        try {
            return $call();
        } catch (Throwable $throwable) {
            Log::warning('Could not ask the provider about a payment.', ['payment_id' => $paymentId, 'error' => $throwable->getMessage()]);

            return null;
        }
    }

    private function isLate(?DateTimeInterface $since): bool
    {
        return $since instanceof DateTimeInterface && now()->subMinutes(self::ALERT_AFTER_MINUTES)->greaterThan($since);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function raiseOnce(string $key, string $message, array $context): void
    {
        if (Cache::add("payments:alerted:{$key}", true, now()->addDays(self::REFUND_STOP_AFTER_DAYS + 1))) {
            Log::error($message, $context);
        }
    }
}
