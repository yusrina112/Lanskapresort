<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Laporan basis kas: pemasukan dihitung saat uang diterima. Pemasukan bersih = pembayaran masuk - refund. */
class ReportService
{
    public function summary(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $gross = (int) Payment::query()->where('status', PaymentStatus::Paid->value)->whereBetween('paid_at', [$start, $end])->sum('amount');
        $refunds = (int) Booking::query()->whereBetween('cancelled_at', [$start, $end])->sum('refund_amount');
        $expenses = (int) Expense::query()->whereBetween('spent_at', [$start->toDateString(), $end->toDateString()])->sum('amount');

        return [
            'period' => $start->locale('id')->translatedFormat('F Y'),
            'gross' => $gross,
            'refunds' => $refunds,
            'revenue' => $gross - $refunds,
            'expenses' => $expenses,
            'profit' => $gross - $refunds - $expenses,
            'new_bookings' => Booking::query()->whereBetween('created_at', [$start, $end])
                ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Expired->value])->count(),
            'units_reserved' => Booking::query()->whereBetween('confirmed_at', [$start, $end])->count(),
            // Sisa tagihan dari pemesanan yang masih berjalan (uang yang belum masuk)
            'receivables' => (int) Booking::query()->whereIn('status', [BookingStatus::Reserved->value])
                ->selectRaw('COALESCE(SUM(total_price - paid_amount), 0) as due')->value('due'),
        ];
    }

    /** Rekapitulasi penjualan: semua pembayaran masuk pada bulan itu. */
    public function salesRecap(int $year, int $month): Collection
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();

        return Payment::query()->with(['booking.villa', 'installment'])
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$start, $start->copy()->endOfMonth()])
            ->orderBy('paid_at')->get()
            ->map(fn (Payment $p) => [
                'tanggal' => $p->paid_at->format('d/m/Y H:i'), 'kode' => $p->booking->code, 'unit' => $p->booking->villa->name,
                'pembeli' => $p->booking->buyer_name, 'tagihan' => $p->installment?->label, 'metode' => $p->method, 'jumlah' => (int) $p->amount,
            ]);
    }
}
