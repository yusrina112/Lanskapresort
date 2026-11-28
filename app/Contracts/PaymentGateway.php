<?php

namespace App\Contracts;

use App\Models\Payment;
use App\Services\PaymentService;

interface PaymentGateway
{
    /** Buat transaksi di gateway, simpan token/url ke $payment, kembalikan respons mentah. */
    public function createTransaction(Payment $payment): array;

    /** Verifikasi + proses notifikasi webhook. Return Payment terkait (atau null kalau tidak dikenal). */
    public function handleNotification(array $payload, PaymentService $payments): ?Payment;
}
