<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Midtrans Snap integration. */
class MidtransGateway implements PaymentGateway
{
    public function createTransaction(Payment $payment): array
    {
        $payment->loadMissing(['booking.villa', 'installment']);
        $booking = $payment->booking;
        $amount = (int) $payment->amount;

        if (! $booking || $amount <= 0) {
            throw new BookingException('Data pemesanan atau nominal pembayaran tidak valid.');
        }

        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(20)
            ->post($this->baseUrl().'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $payment->order_id,
                    'gross_amount' => $amount,
                ],
                'customer_details' => [
                    'first_name' => $booking->buyer_name,
                    'phone' => $booking->buyer_phone,
                ],
                'item_details' => [[
                    'id' => (string) ($payment->installment_id ?? $payment->id),
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => Str::limit(
                        trim(($booking->villa?->name ?? 'Unit').' - '.($payment->installment?->label ?? 'Pembayaran')),
                        50,
                        ''
                    ),
                ]],
                'expiry' => [
                    'unit' => 'hours',
                    'duration' => 24,
                ],
            ]);

        if (! $response->successful()) {
            throw new BookingException('Gagal membuat transaksi pembayaran. Coba lagi sebentar.');
        }

        $data = $response->json() ?? [];
        $token = $data['token'] ?? null;
        $redirectUrl = $data['redirect_url'] ?? null;

        if (! $redirectUrl) {
            throw new BookingException('Tautan pembayaran dari gateway tidak diterima.');
        }

        $payment->forceFill([
            'gateway' => 'midtrans',
            'snap_token' => $token,
            'payment_url' => $redirectUrl,
        ])->save();

        return $data;
    }

        public function handleNotification(array $payload, PaymentService $payments): ?Payment
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        if ($orderId === '') {
            return null;
        }

        $payment = Payment::query()->where('order_id', $orderId)->first();
        if (! $payment) {
            return null;
        }

        // Isi notifikasi tidak dipercaya. Ambil status asli dari Midtrans.
        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(20)
            ->get($this->apiUrl().'/v2/'.rawurlencode($orderId).'/status');

        $data = $response->json() ?? [];

        if (! $response->successful()
            || ($data['order_id'] ?? null) !== $orderId
            || ! isset($data['transaction_status'])) {
            throw new BookingException('Status pembayaran tidak dapat diverifikasi.');
        }

        if ((int) round((float) ($data['gross_amount'] ?? 0)) !== (int) $payment->amount) {
            throw new BookingException('Nominal notifikasi tidak cocok dengan tagihan.');
        }

        $status = $data['transaction_status'];
        $fraud = $data['fraud_status'] ?? 'accept';

        if (in_array($status, ['settlement', 'capture'], true) && $fraud === 'accept') {
            $payments->markPaid($payment, $data);
        } elseif (in_array($status, ['deny', 'cancel', 'failure'], true)) {
            $payments->markFailed($payment, PaymentStatus::Failed, $data);
        } elseif ($status === 'expire') {
            $payments->markFailed($payment, PaymentStatus::Expired, $data);
        }

        return $payment->refresh();
    }

    private function apiUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }
}