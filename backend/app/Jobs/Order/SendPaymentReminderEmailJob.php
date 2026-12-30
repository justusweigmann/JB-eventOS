<?php

namespace HiEvents\Jobs\Order;

use HiEvents\DomainObjects\Status\InvoiceStatus;
use HiEvents\DomainObjects\Status\OrderPaymentStatus;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\Models\Order;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use HiEvents\Services\Domain\Mail\SendPaymentReminderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendPaymentReminderEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(SendPaymentReminderService $service, OrderRepositoryInterface $orderRepository): void
    {
        $now = Carbon::now();

        $targetDates = [
            $now->copy()->addDays(3)->toDateString(),
            $now->copy()->addDay()->toDateString(),
        ];

        Log::info('Payment Reminder Job started', [
            'target_dates' => $targetDates,
        ]);

        $matchingInvoice = function ($query) use ($targetDates): void {
            $query
                ->where('status', InvoiceStatus::UNPAID->name)
                ->where(function ($query) use ($targetDates): void {
                    $query
                        ->whereDate('due_date', $targetDates[0])
                        ->orWhereDate('due_date', $targetDates[1]);
                });
        };

        $ordersProcessed = 0;
        $orderIds = [];

        Order::query()
            ->where('status', OrderStatus::AWAITING_OFFLINE_PAYMENT->name)
            ->where('payment_status', OrderPaymentStatus::AWAITING_OFFLINE_PAYMENT->name)
            ->whereHas('invoices', $matchingInvoice)
            ->with(['invoices' => $matchingInvoice])
            ->chunkById(1000, function ($orders) use (
                $now,
                $service,
                $orderRepository,
                &$ordersProcessed,
                &$orderIds
            ): void {
                foreach ($orders as $order) {
                    try {
                        $invoice = $order->invoices
                            ->sortBy('due_date')
                            ->first();

                        if (! $invoice) {
                            continue;
                        }

                        $dueDate = Carbon::parse($invoice->due_date);
                        $hoursUntilExpiry = (int) round($now->diffInHours($dueDate, false));

                        $service->sendPaymentReminderEmail(
                            $orderRepository->findById($order->id),
                            $dueDate->toIso8601String(),
                            $hoursUntilExpiry
                        );

                        $ordersProcessed++;
                        $orderIds[] = $order->id;
                    } catch (Throwable $exception) {
                        Log::error('Payment Reminder Job failed for order', [
                            'order_id' => $order->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        Log::info('Payment Reminder Job completed', [
            'orders_processed' => $ordersProcessed,
            'order_ids' => $orderIds,
            'target_dates' => $targetDates,
        ]);
    }
}
