<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InstallmentStatus;
use App\Enums\Scheme;
use App\Enums\VillaStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Models\Villa;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private InstallmentService $installments,
    ) {
    }

    /**
     * Pesan satu unit. Unit ditahan sampai booking fee dibayar (default 24 jam).
     *
     * @param array{scheme:string,buyer_name?:string,buyer_phone?:string,buyer_notes?:string} $data
     */
    public function create(User $customer, Villa $villa, array $data, ?User $actor = null): Booking
    {
        $scheme = Scheme::tryFrom((string) ($data['scheme'] ?? '')) ?? throw new BookingException('Skema pembayaran tidak valid.');

        return DB::transaction(function () use ($customer, $villa, $data, $actor, $scheme) {
            // Kunci baris unit supaya dua orang tidak bisa memesan unit yang sama bersamaan.
            $villa = Villa::query()->with('type')->whereKey($villa->id)->lockForUpdate()->firstOrFail();

            if (! $this->availability->isAvailable($villa)) {
                throw new BookingException('Unit ini sudah dipesan atau tidak tersedia.');
            }
            $base = $villa->price();
            if ($base <= 0) {
                throw new BookingException('Harga unit belum diatur.');
            }

            $booking = Booking::query()->create([
                'code' => $this->generateCode(),
                'user_id' => $customer->id,
                'villa_id' => $villa->id,
                'scheme' => $scheme,
                'base_price' => $base,
                'markup_percent' => $this->installments->markup($scheme),
                'total_price' => $this->installments->total($base, $scheme),
                'buyer_name' => $data['buyer_name'] ?? $customer->name,
                'buyer_phone' => Phone::normalize($data['buyer_phone'] ?? (string) $customer->phone),
                'buyer_notes' => $data['buyer_notes'] ?? null,
                'status' => BookingStatus::Pending,
                'hold_expires_at' => now()->addHours((int) Setting::get('hold_hours', 24)),
                'created_by' => $actor?->id,
            ]);
            $this->installments->createPlan($booking);

            return $booking->load('installments');
        });
    }

    /** Sinkronkan status setelah ada pembayaran masuk. */
    public function refreshStatus(Booking $booking): Booking
    {
        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Reserved], true)) {
            return $booking;
        }
        $feePaid = $booking->installments()->where('kind', 'fee')->where('status', InstallmentStatus::Paid->value)->exists();

        if ($booking->isFullyPaid()) {
            $booking->forceFill([
                'status' => BookingStatus::Paid, 'paid_off_at' => now(),
                'confirmed_at' => $booking->confirmed_at ?? now(), 'hold_expires_at' => null,
            ])->save();
        } elseif ($feePaid && $booking->status === BookingStatus::Pending) {
            // Booking fee masuk -> unit aman, hold dilepas, jatuh tempo tagihan berikutnya dihitung dari hari ini
            $booking->forceFill(['status' => BookingStatus::Reserved, 'confirmed_at' => now(), 'hold_expires_at' => null])->save();
            $this->installments->reschedule($booking, today());
        }

        return $booking;
    }

    /** Lepas unit yang ditahan tapi booking fee-nya tidak dibayar. Return jumlah yang kedaluwarsa. */
    public function expireHolds(): int
    {
        $expired = Booking::query()->where('status', BookingStatus::Pending->value)->where('hold_expires_at', '<', now())->get();
        foreach ($expired as $booking) {
            DB::transaction(function () use ($booking) {
                $booking->forceFill(['status' => BookingStatus::Expired, 'hold_expires_at' => null])->save();
                $booking->installments()->update(['status' => InstallmentStatus::Cancelled->value]);
            });
        }

        return $expired->count();
    }

    /** Batalkan pemesanan. $refund = nominal yang dikembalikan (diputuskan admin). */
    public function cancel(Booking $booking, string $reason, int $refund = 0): Booking
    {
        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Reserved, BookingStatus::Paid], true)) {
            throw new BookingException('Pemesanan ini tidak bisa dibatalkan.');
        }
        if ($refund < 0 || $refund > (int) $booking->paid_amount) {
            throw new BookingException('Nominal refund tidak boleh melebihi total yang sudah dibayar.');
        }

        return DB::transaction(function () use ($booking, $reason, $refund) {
            $booking->forceFill([
                'status' => BookingStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason,
                'refund_amount' => $refund, 'hold_expires_at' => null,
            ])->save();
            $booking->installments()
                ->whereIn('status', [InstallmentStatus::Unpaid->value, InstallmentStatus::Overdue->value])
                ->update(['status' => InstallmentStatus::Cancelled->value]);

            return $booking;
        });
    }

    /** PPJB hanya setelah lunas. Unit otomatis ditandai terjual. */
    public function markPpjb(Booking $booking): Booking
    {
        if ($booking->status !== BookingStatus::Paid) {
            throw new BookingException('PPJB baru bisa dicatat setelah seluruh pembayaran lunas.');
        }

        return DB::transaction(function () use ($booking) {
            $booking->forceFill(['status' => BookingStatus::Ppjb, 'ppjb_at' => now()])->save();
            $booking->villa->forceFill(['status' => VillaStatus::Sold])->save();

            return $booking;
        });
    }

    private function generateCode(): string
    {
        do {
            $code = 'LR-'.Str::upper(Str::random(6));
        } while (Booking::query()->where('code', $code)->exists());

        return $code;
    }
}
