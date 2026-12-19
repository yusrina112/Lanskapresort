<?php

namespace App\Services;

use App\Enums\InstallmentStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Installment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private BookingService $bookings)
    {
    }

    /** Buat tagihan pembayaran (belum dibayar) untuk satu cicilan, siap dikirim ke payment gateway. */
    public function createPending(Installment $installment, string $method = 'gateway', ?string $gateway = null): Payment
    {
        $remaining = (int) $installment->remaining();

        if ($remaining <= 0 || $installment->status === InstallmentStatus::Cancelled) {
            throw new BookingException('Tagihan ini sudah lunas atau dibatalkan.');
        }

        return Payment::query()->create([
            'booking_id' => $installment->booking_id,
            'installment_id' => $installment->id,
            'order_id' => $this->orderId($installment),
            'method' => $method,
            'gateway' => $gateway,
            'amount' => $remaining,
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(24),
        ]);
    }

    /** Admin mencatat pembayaran cash / transfer langsung. */
    public function recordManual(Installment $installment, int $amount, User $admin, string $method = 'cash', ?string $note = null): Payment
    {
        if ($amount <= 0 || $amount > (int) $installment->remaining()) {
            throw new BookingException('Nominal harus lebih dari 0 dan tidak melebihi sisa tagihan.');
        }

        $payment = Payment::query()->create([
            'booking_id' => $installment->booking_id,
            'installment_id' => $installment->id,
            'order_id' => $this->orderId($installment),
            'method' => $method,
            'amount' => $amount,
            'status' => PaymentStatus::Pending,
            'received_by' => $admin->id,
            'note' => $note,
        ]);

        return $this->markPaid($payment);
    }

    /** Dipanggil saat webhook gateway bilang berhasil, atau oleh recordManual(). Aman dipanggil berulang (idempoten). */
    public function markPaid(Payment $payment, ?array $payload = null): Payment
    {
        return DB::transaction(function () use ($payment, $payload) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === PaymentStatus::Paid) {
                return $payment;
            }

            $payment->forceFill([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'raw_payload' => $payload ?? $payment->raw_payload,
            ])->save();

            if ($payment->installment_id) {
                $installment = Installment::query()->lockForUpdate()->findOrFail($payment->installment_id);
                $installment->paid_amount = (int) $installment->paid_amount + (int) $payment->amount;

                if ($installment->paid_amount >= $installment->amount) {
                    $installment->status = InstallmentStatus::Paid;
                    $installment->paid_at = now();
                }
                $installment->save();
            }

            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);
            $booking->paid_amount = (int) $booking->paid_amount + (int) $payment->amount;
            $booking->save();

            $this->bookings->refreshStatus($booking);

            return $payment->refresh();
        });
    }

    public function markFailed(Payment $payment, PaymentStatus $status = PaymentStatus::Failed, ?array $payload = null): Payment
    {
        if ($payment->status === PaymentStatus::Pending) {
            $payment->forceFill(['status' => $status, 'raw_payload' => $payload ?? $payment->raw_payload])->save();
        }

        return $payment;
    }

    private function orderId(Installment $installment): string
    {
        $installment->loadMissing('booking');
        $code = $installment->booking?->code ?? 'BK';

        // Midtrans membatasi order_id maksimal 50 karakter
        return Str::limit($code, 35, '').'-'.$installment->sequence.'-'.Str::upper(Str::random(5));
    }
}