<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InstallmentStatus;
use App\Enums\Scheme;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Installment;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Skema pembayaran Lanskap Resort.
 *  - Booking fee (default Rp10.000.000) dibayar lebih dulu dan diperhitungkan sebagai bagian dari pembayaran.
 *  - Tunai     : pelunasan (harga - booking fee) paling lambat H+7.
 *  - 3 bulan   : harga +10%, DP 50% dari harga setelah penyesuaian (dikurangi booking fee) paling lambat H+7,
 *                sisanya 2 tahap dalam 3 bulan.
 *  - 6 bulan   : harga +20%, DP 50% (dikurangi booking fee) paling lambat H+7, sisanya 5 tahap dalam 6 bulan.
 * Semua angka bisa diubah di menu Pengaturan.
 */
class InstallmentService
{
    public function feeAmount(): int
    {
        return (int) Setting::get('booking_fee', 10_000_000);
    }

    public function markup(Scheme $s): int
    {
        return $s->isCash() ? 0 : (int) Setting::get('markup_'.$s->value, $s->defaultMarkup());
    }

    /** Harga setelah penyesuaian skema, dibulatkan ke Rp 1.000. */
    public function total(int $base, Scheme $s): int
    {
        return (int) (round($base * (100 + $this->markup($s)) / 100 / 1000) * 1000);
    }

    /**
     * Jadwal tagihan. due_date dihitung dari $start (hari booking fee dibayar).
     *
     * @return array<int,array{sequence:int,kind:string,label:string,amount:int,offset:int,due_date:Carbon}>
     */
    public function plan(int $base, Scheme $s, ?CarbonInterface $start = null): array
    {
        $start = Carbon::parse(($start ?? today())->toDateString())->startOfDay();
        $total = $this->total($base, $s);
        $fee = $this->feeAmount();
        $dpDays = (int) Setting::get('dp_days', 7);

        if ($base <= 0 || $total <= $fee) {
            throw new BookingException('Harga unit belum diatur dengan benar.');
        }

        $rows = [['kind' => 'fee', 'label' => 'Booking fee', 'amount' => $fee, 'offset' => 0]];

        if ($s->isCash()) {
            $rows[] = ['kind' => 'settlement', 'label' => 'Pelunasan', 'amount' => $total - $fee, 'offset' => $dpDays];
        } else {
            $dp = (int) (round($total * (float) Setting::get('dp_percent', 50) / 100 / 1000) * 1000);
            if ($dp <= $fee || $dp >= $total) {
                throw new BookingException('Pengaturan DP tidak valid.');
            }
            $rows[] = ['kind' => 'dp', 'label' => 'DP (setelah dikurangi booking fee)', 'amount' => $dp - $fee, 'offset' => $dpDays];

            $remaining = $total - $dp;
            $n = $s->stages();
            $days = $s->months() * 30;
            $each = (int) (floor($remaining / $n / 1000) * 1000);
            $assigned = 0;
            for ($i = 1; $i <= $n; $i++) {
                $amount = $i === $n ? $remaining - $assigned : $each; // tahap terakhir menyerap sisa pembulatan
                $assigned += $amount;
                $rows[] = [
                    'kind' => 'stage',
                    'label' => $i === $n ? "Tahap $i (pelunasan)" : "Tahap $i",
                    'amount' => $amount,
                    'offset' => (int) round($days * $i / $n),
                ];
            }
        }

        foreach ($rows as $i => &$row) {
            $row['sequence'] = $i + 1;
            $row['due_date'] = $start->copy()->addDays($row['offset']);
        }
        unset($row);

        return $rows;
    }

    public function createPlan(Booking $booking): void
    {
        foreach ($this->plan((int) $booking->base_price, $booking->scheme, today()) as $r) {
            $booking->installments()->create([
                'sequence' => $r['sequence'], 'kind' => $r['kind'], 'label' => $r['label'],
                'amount' => $r['amount'], 'due_date' => $r['due_date']->toDateString(),
            ]);
        }
    }

    /** Setelah booking fee dibayar, jatuh tempo tagihan berikutnya dihitung ulang dari hari itu (H+7 dst). */
    public function reschedule(Booking $booking, CarbonInterface $start): void
    {
        foreach ($this->plan((int) $booking->base_price, $booking->scheme, $start) as $r) {
            if ($r['kind'] === 'fee') {
                continue;
            }
            $booking->installments()->where('sequence', $r['sequence'])
                ->whereIn('status', [InstallmentStatus::Unpaid->value, InstallmentStatus::Overdue->value])
                ->update(['due_date' => $r['due_date']->toDateString(), 'status' => InstallmentStatus::Unpaid->value]);
        }
    }

    /** Tandai tagihan yang lewat jatuh tempo. Return jumlah yang ditandai. */
    public function markOverdue(): int
    {
        return Installment::query()
            ->where('status', InstallmentStatus::Unpaid->value)
            ->where('due_date', '<', today()->toDateString())
            ->whereHas('booking', fn ($q) => $q->whereIn('status', BookingStatus::activeValues()))
            ->update(['status' => InstallmentStatus::Overdue->value]);
    }
}
