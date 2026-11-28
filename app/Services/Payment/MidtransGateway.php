<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Midtrans Snap. Cek ulang field & endpoint dengan dokumentasi/sandbox Midtrans sebelum produksi. */
class MidtransGateway implements PaymentGateway
{
    public function createTransaction(Payment $payment): array
    {
        $payment->loadMissing(['booking.villa', 'installment']);
        $booking = $payment->booking;

        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->post($this->baseUrl().'/snap/v1/transactions', [
                'transaction_details' => ['order_id' => $payment->order_id, 'gross_amount' => $payment->amount],
                'customer_details' => ['first_name' => $booking->buyer_name, 'phone' => $booking->buyer_phone],
                'item_details' => [[
                    'id' => (string) $payment->installment_id,
                    'price' => $payment->amount,
                    'quantity' => 1,
                    'name' => Str::limit("{$booking->villa->name} - {$payment->installment?->label}", 50, ''),
                ]],
                'expiry' => ['unit' => 'hours', 'duration' => 24],
            ]);

        if (! $response->successful()) {
            throw new BookingException('Gagal membuat transaksi pembayaran. Coba lagi sebentar.');
        }

        $payment->forceFill([
            'gateway' => 'midtrans',
            'snap_token' => $response->json('token'),
            'payment_url' => $response->json('redirect_url'),
        ])->save();

        return $response->json();
    }

    public function handleNotification(array $payload, PaymentService $payments): ?Payment
    {
        $expected = hash('sha512',
            ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').config('services.midtrans.server_key')
        );

        if (! hash_equals($expected, (string) ($payload['signature_key'] ?? ''))) {
            throw new BookingException('Signature notifikasi tidak valid.');
        }

        $payment = Payment::query()->where('order_id', $payload['order_id'])->first();
        if (! $payment) {
            return null;
        }

        // Jangan percaya status saja: nominal juga harus cocok dengan tagihan kita.
        if ((int) round((float) $payload['gross_amount']) !== (int) $payment->amount) {
            throw new BookingException('Nominal notifikasi tidak cocok dengan tagihan.');
        }

        $status = $payload['transaction_status'] ?? '';
        $fraud = $payload['fraud_status'] ?? 'accept';

        if (in_array($status, ['settlement', 'capture'], true) && $fraud === 'accept') {
            $payments->markPaid($payment, $payload);
        } elseif (in_array($status, ['deny', 'cancel', 'failure'], true)) {
            $payments->markFailed($payment, PaymentStatus::Failed, $payload);
        } elseif ($status === 'expire') {
            $payments->markFailed($payment, PaymentStatus::Expired, $payload);
        }

        return $payment->refresh();
    }

    private function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }
}
