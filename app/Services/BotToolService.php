<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Setting;
use App\Models\Villa;
use App\Support\Money;
use App\Support\Phone;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * "Tangan" bot WhatsApp ke database. LLM tidak pernah menyentuh database langsung;
 * ia hanya boleh memanggil tool di bawah ini, dan semuanya READ-ONLY.
 *
 * Aturan keamanan penting: nomor pengirim ($senderPhone) berasal dari webhook WhatsApp,
 * BUKAN dari argumen yang ditulis LLM, jadi customer A tidak bisa menanyakan booking customer B.
 * Data keuangan/laporan tidak punya tool sama sekali, jadi bot tidak bisa membocorkannya.
 *
 * definitions() memakai format JSON-schema generik; tinggal dipetakan ke format tool
 * provider LLM yang dipakai (Claude / Gemini / OpenAI semuanya mirip).
 */
class BotToolService
{
    public function __construct(
        private AvailabilityService $availability,
        private PricingService $pricing,
    ) {
    }

    public function definitions(): array
    {
        $dates = [
            'check_in' => ['type' => 'string', 'description' => 'Tanggal check-in, format YYYY-MM-DD'],
            'check_out' => ['type' => 'string', 'description' => 'Tanggal check-out, format YYYY-MM-DD'],
        ];

        return [
            [
                'name' => 'check_availability',
                'description' => 'Cari villa yang masih kosong pada rentang tanggal, beserta total harganya.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => $dates + ['guests' => ['type' => 'integer', 'description' => 'Jumlah tamu (opsional)']],
                    'required' => ['check_in', 'check_out'],
                ],
            ],
            [
                'name' => 'villa_info',
                'description' => 'Detail satu villa: kapasitas, kamar, fasilitas, harga dasar.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => ['villa' => ['type' => 'string', 'description' => 'Kode (mis. A1) atau nama villa']],
                    'required' => ['villa'],
                ],
            ],
            [
                'name' => 'list_facilities',
                'description' => 'Daftar fasilitas umum kawasan villa (kolam, taman, dll).',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass()],
            ],
            [
                'name' => 'price_quote',
                'description' => 'Hitung total harga satu villa untuk rentang tanggal (sudah termasuk tarif weekend/musiman).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => ['villa' => ['type' => 'string']] + $dates,
                    'required' => ['villa', 'check_in', 'check_out'],
                ],
            ],
            [
                'name' => 'payment_rules',
                'description' => 'Aturan pembayaran: cash, DP, cicilan, batas pelunasan, masa tahan unit.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass()],
            ],
            [
                'name' => 'my_bookings',
                'description' => 'Booking milik orang yang sedang chat (status, sisa tagihan, jatuh tempo). Tidak butuh argumen.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass()],
            ],
        ];
    }

    /** @return array<string,mixed> Selalu array biasa agar bisa langsung di-JSON-kan kembali ke LLM. */
    public function execute(string $tool, array $args, string $senderPhone): array
    {
        try {
            return match ($tool) {
                'check_availability' => $this->checkAvailability($args),
                'villa_info' => $this->villaInfo((string) ($args['villa'] ?? '')),
                'list_facilities' => $this->listFacilities(),
                'price_quote' => $this->priceQuote($args),
                'payment_rules' => $this->paymentRules(),
                'my_bookings' => $this->myBookings($senderPhone),
                default => ['error' => 'Tool tidak dikenal.'],
            };
        } catch (Throwable $e) {
            // Pesan error ke LLM dibuat generik; detail teknis tidak boleh bocor ke customer.
            return ['error' => $e instanceof \App\Exceptions\BookingException ? $e->getMessage() : 'Data tidak bisa diproses, coba periksa format tanggal/nama villa.'];
        }
    }

    private function checkAvailability(array $a): array
    {
        [$in, $out] = $this->dates($a);
        $guests = isset($a['guests']) ? (int) $a['guests'] : null;

        $villas = $this->availability->availableVillas($in, $out, $guests)->map(function (Villa $v) use ($in, $out) {
            $quote = $this->pricing->quote($v, $in, $out);

            return [
                'kode' => $v->code,
                'nama' => $v->name,
                'kapasitas' => $v->maxGuests(),
                'total_harga' => Money::rupiah($quote['total']),
                'jumlah_malam' => $quote['nights'],
            ];
        });

        return ['tersedia' => $villas->values()->all(), 'jumlah' => $villas->count()];
    }

    private function villaInfo(string $query): array
    {
        $v = $this->findVilla($query);

        return [
            'kode' => $v->code,
            'nama' => $v->name,
            'tipe' => $v->type?->name,
            'kapasitas' => $v->maxGuests(),
            'kamar_tidur' => $v->bedrooms ?? $v->type?->bedrooms,
            'kamar_mandi' => $v->bathrooms ?? $v->type?->bathrooms,
            'harga_weekday' => Money::rupiah($v->weekdayPrice()),
            'harga_weekend' => Money::rupiah($v->weekendPrice()),
            'minimal_malam' => $v->minNights(),
            'fasilitas' => $v->facilities->pluck('name')->all(),
            'deskripsi' => $v->description,
        ];
    }

    private function listFacilities(): array
    {
        return ['fasilitas_umum' => Facility::query()->where('is_general', true)->orderBy('sort_order')->pluck('name')->all()];
    }

    private function priceQuote(array $a): array
    {
        [$in, $out] = $this->dates($a);
        $v = $this->findVilla((string) ($a['villa'] ?? ''));
        $q = $this->pricing->quote($v, $in, $out);

        return [
            'villa' => $v->name,
            'jumlah_malam' => $q['nights'],
            'total' => Money::rupiah($q['total']),
            'rata_rata_per_malam' => Money::rupiah($q['average']),
            'tersedia' => $this->availability->isAvailable($v, $in, $out),
        ];
    }

    private function paymentRules(): array
    {
        $lunas = (int) Setting::get('full_payment_days_before', 1);

        return [
            'metode' => ['cash (lunas sekali bayar)', 'cicilan (DP + cicilan)'],
            'dp_minimal_persen' => (float) Setting::get('dp_min_percent', 10),
            'cicilan_maksimal_bulan' => (int) Setting::get('installment_max_months', 3),
            'jumlah_cicilan_dan_nominal_dp' => 'disesuaikan dengan CS / admin',
            'batas_pelunasan' => $lunas.' hari sebelum check-in (harus lunas sebelum menginap)',
            'masa_tahan_unit_jam' => (int) Setting::get('hold_hours', 24),
            'checkin' => Setting::get('checkin_time', '14:00'),
            'checkout' => Setting::get('checkout_time', '12:00'),
        ];
    }

    private function myBookings(string $senderPhone): array
    {
        $phone = Phone::normalize($senderPhone);

        $bookings = Booking::query()
            ->with(['villa', 'installments'])
            ->where(fn ($q) => $q->where('guest_phone', $phone)->orWhereHas('user', fn ($u) => $u->where('phone', $phone)))
            ->latest()
            ->limit(5)
            ->get();

        return ['booking' => $bookings->map(function (Booking $b) {
            $next = $b->installments->first(fn ($i) => $i->remaining() > 0 && $i->status->value !== 'cancelled');

            return [
                'kode' => $b->code,
                'villa' => $b->villa->name,
                'check_in' => $b->check_in->toDateString(),
                'check_out' => $b->check_out->toDateString(),
                'status' => $b->status->label(),
                'total' => Money::rupiah($b->total_price),
                'sudah_dibayar' => Money::rupiah($b->paid_amount),
                'sisa_tagihan' => Money::rupiah($b->outstanding()),
                'tagihan_berikutnya' => $next ? ['label' => $next->label, 'nominal' => Money::rupiah($next->remaining()), 'jatuh_tempo' => $next->due_date->toDateString()] : null,
            ];
        })->all()];
    }

    private function findVilla(string $query): Villa
    {
        $villa = Villa::query()->with(['type', 'facilities'])
            ->where(fn ($q) => $q->where('code', strtoupper($query))->orWhere('name', 'like', '%'.$query.'%'))
            ->first();

        return $villa ?? throw new \App\Exceptions\BookingException('Villa "'.$query.'" tidak ditemukan.');
    }

    /** @return array{0:Carbon,1:Carbon} */
    private function dates(array $a): array
    {
        return [Carbon::parse($a['check_in'] ?? '')->startOfDay(), Carbon::parse($a['check_out'] ?? '')->startOfDay()];
    }
}
