<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\InstallmentStatus;
use App\Enums\VillaStatus;
use App\Exceptions\BookingException;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Facility;
use App\Models\Installment;
use App\Models\Setting;
use App\Models\Siteplan;
use App\Models\Villa;
use App\Models\VillaType;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    // ---------------- Dashboard ----------------
    public function dashboard(ReportService $reports, AvailabilityService $a)
    {
        return view('admin.dashboard', [
            'r' => $reports->summary((int) now()->year, (int) now()->month),
            'counts' => $a->states()->countBy(),
            'pending' => Booking::with('villa')->where('status', BookingStatus::Pending->value)->latest()->take(8)->get(),
            'overdue' => Installment::with('booking.villa')->where('status', InstallmentStatus::Overdue->value)->orderBy('due_date')->take(8)->get(),
            'due' => Installment::with('booking.villa')->where('status', InstallmentStatus::Unpaid->value)
                ->whereHas('booking', fn ($q) => $q->whereIn('status', BookingStatus::activeValues()))
                ->whereBetween('due_date', [today()->toDateString(), today()->addDays(7)->toDateString()])->orderBy('due_date')->take(8)->get(),
        ]);
    }

    // ---------------- Unit & siteplan ----------------
    public function units(AvailabilityService $a)
    {
        $plan = Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']);

        return view('admin.units', [
            'plan' => $plan,
            'villas' => Villa::with('type')->orderBy('sort_order')->orderBy('code')->paginate(2)->withQueryString(),
            'types' => VillaType::orderBy('sort_order')->orderBy('name')->get(), // FIX: semua tipe muncul
            'viewNames' => Facility::where('kind', 'view')->orderBy('sort_order')->pluck('name'),
            'states' => $a->states(),
        ]);
    }

    public function siteplanSave(Request $r)
    {
        $d = $r->validate(['image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120', 'width' => 'nullable|integer|min:100|max:5000', 'height' => 'nullable|integer|min:100|max:5000']);
        $plan = Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']);

        if ($r->hasFile('image')) {
            if ($plan->image_path) {
                Storage::disk('public')->delete($plan->image_path);
            }
            $plan->image_path = $r->file('image')->store('siteplans', 'public');
            [$w, $h] = @getimagesize($r->file('image')->getRealPath()) ?: [null, null];
            $plan->width = $w ?: $plan->width;
            $plan->height = $h ?: $plan->height;
        } else {
            $plan->width = $d['width'] ?? $plan->width;
            $plan->height = $d['height'] ?? $plan->height;
        }
        $plan->save();
        $this->log('siteplan.save', $plan);

        return back()->with('ok', 'Siteplan disimpan.');
    }

    public function siteplanDestroy()
    {
        $plan = Siteplan::where('is_active', true)->first();
        if ($plan && $plan->image_path) {
            Storage::disk('public')->delete($plan->image_path);
            $plan->image_path = null;
            $plan->save();
            $this->log('siteplan.delete', $plan);
        }

        return back()->with('ok', 'Gambar siteplan dihapus.');
    }

    private function nextAutoShape(Siteplan $plan, int $indexOffset = 0): array
    {
        $w = 130;
        $h = 75;
        $gap = 16;
        $margin = 24;
        $canvasW = max(400, (int) ($plan->width ?: 1200));
        $canvasH = max(300, (int) ($plan->height ?: 800));
        $cols = max(1, (int) floor(($canvasW - $margin * 2 + $gap) / ($w + $gap)));

        $count = Villa::where('siteplan_id', $plan->id)->count() + $indexOffset;
        $col = $count % $cols;
        $row = (int) floor($count / $cols);

        $x = min($canvasW - $w, $margin + $col * ($w + $gap));
        $y = min($canvasH - $h, $margin + $row * ($h + $gap));

        return ['x' => max(0, $x), 'y' => max(0, $y), 'w' => $w, 'h' => $h];
    }

    private function unitRules(bool $withCoords = true): array
    {
        $rules = [
            'name' => 'required|string|max:100',
            'villa_type_id' => 'required|exists:villa_types,id',
            'view' => 'nullable|string|max:50',
            'status' => 'required|in:'.implode(',', array_column(VillaStatus::cases(), 'value')),
        ];

        if ($withCoords) {
            $rules += [
                'x' => 'required|integer|min:0',
                'y' => 'required|integer|min:0',
                'w' => 'required|integer|min:10',
                'h' => 'required|integer|min:10',
            ];
        }

        return $rules;
    }

    public function unitStore(Request $r)
    {
        $d = $r->validate($this->unitRules(false) + ['code' => 'required|string|max:20|unique:villas,code']);
        $plan = Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']);

        $villa = Villa::create([
            'siteplan_id' => $plan->id,
            'villa_type_id' => $d['villa_type_id'],
            'code' => $d['code'],
            'name' => $d['name'],
            'slug' => $this->slug($d['code'], $d['name']),
            'status' => $d['status'],
            'view' => $d['view'] ?? null,
            'shape_type' => 'rect',
            'shape' => $this->nextAutoShape($plan),
        ]);
        $this->log('unit.create', $villa);

        return back()->with('ok', "Unit {$villa->code} ditambahkan.");
    }

    public function unitUpdate(Request $r, Villa $villa)
    {
        $d = $r->validate($this->unitRules());
        $villa->update([
            'villa_type_id' => $d['villa_type_id'],
            'name' => $d['name'],
            'status' => $d['status'],
            'view' => $d['view'] ?? null,
            'shape_type' => 'rect',
            'shape' => ['x' => (int) $d['x'], 'y' => (int) $d['y'], 'w' => (int) $d['w'], 'h' => (int) $d['h']],
        ]);
        $this->log('unit.update', $villa);

        return back()->with('ok', "Unit {$villa->code} diperbarui.");
    }

    public function unitPositions(Request $request)
    {
        $user = $request->user();
        $isAdmin = (bool) ($user && (
            (method_exists($user, 'isAdmin') && $user->isAdmin())
            || (($user->role ?? null) === 'admin')
            || (($user->is_admin ?? false) === true)
        ));
        abort_unless($isAdmin, 403);

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer', 'exists:villas,id'],
            'items.*.x' => ['required', 'numeric'],
            'items.*.y' => ['required', 'numeric'],
            'items.*.w' => ['required', 'numeric', 'min:20'],
            'items.*.h' => ['required', 'numeric', 'min:20'],
        ]);

        foreach ($data['items'] as $item) {
            $shape = [
                'x' => (int) round($item['x']),
                'y' => (int) round($item['y']),
                'w' => (int) round($item['w']),
                'h' => (int) round($item['h']),
            ];

            Villa::whereKey($item['id'])->update([
                'shape_type' => 'rect',
                'shape' => json_encode($shape),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    public function unitDestroy(Villa $villa)
    {
        $props = ['code' => $villa->code, 'name' => $villa->name];
        $this->log('unit.delete', $villa, $props);
        $villa->delete();

        return back()->with('ok', "Unit {$props['code']} dihapus.");
    }

    /** CSV dengan header: code,name,type,view (koordinat otomatis). */
    public function unitImport(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:csv,txt|max:512']);
        $plan = Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']);
        $types = VillaType::all()->keyBy(fn ($t) => Str::lower($t->name));

        $fh = fopen($r->file('file')->getRealPath(), 'r');
        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);

            return back()->with('err', 'File CSV kosong.');
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($fh);

        $head = array_map(fn ($h) => Str::lower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($fh, 0, $delimiter) ?: []);
        if (! in_array('code', $head, true)) {
            fclose($fh);

            return back()->with('err', "Kolom 'code' tidak ditemukan di header CSV.");
        }

        $count = 0;
        $skipped = 0;
        while (($row = fgetcsv($fh, 0, $delimiter)) !== false && $count < 300) {
            $row = array_combine($head, array_slice(array_pad($row, count($head), null), 0, count($head))) ?: [];
            $code = trim((string) ($row['code'] ?? ''));
            if ($code === '') {
                $skipped++;
                continue;
            }
            $type = $types[Str::lower(trim((string) ($row['type'] ?? '')))] ?? null;
            $villa = Villa::firstOrNew(['code' => $code]);
            $villa->siteplan_id = $plan->id;
            $villa->name = trim((string) ($row['name'] ?? '')) ?: ($villa->name ?: ($type ? "{$type->name} $code" : "Unit $code"));
            $villa->villa_type_id = $type?->id ?? $villa->villa_type_id;
            $villa->view = trim((string) ($row['view'] ?? '')) ?: $villa->view;
            if (! $villa->exists && ! $villa->status) {
                $villa->status = VillaStatus::Available->value;
            }
            $villa->shape_type = 'rect';
            $villa->shape = $villa->exists && is_array($villa->shape) && ! empty($villa->shape)
                ? $villa->shape
                : $this->nextAutoShape($plan, $count);
            $villa->slug = $villa->slug ?: $this->slug($code, $villa->name);
            $villa->save();
            $count++;
        }
        fclose($fh);
        $this->log('unit.import', null, ['rows' => $count, 'skipped' => $skipped]);

        $msg = "$count unit diimpor".($skipped > 0 ? " ($skipped baris dilewati)." : '.');

        return back()->with($count > 0 ? 'ok' : 'err', $msg);
    }

    // ---------------- Tipe vila ----------------
    public function types()
    {
        return view('admin.types', [
            'types' => VillaType::withCount('villas')->orderBy('sort_order')->orderBy('id')->paginate(2)->withQueryString(),
        ]);
    }

    public function typeStore(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100|unique:villa_types,name',
            'subtitle' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1500',
            'base_price' => 'required|integer|min:1',
            'specs' => 'nullable|string|max:1000',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $type = new VillaType([
            'name' => $d['name'],
            'subtitle' => $d['subtitle'] ?? null,
            'description' => $d['description'] ?? null,
            'base_price' => $d['base_price'],
            'specs' => $this->parseSpecs($d['specs'] ?? ''),
            'sort_order' => ((int) VillaType::max('sort_order')) + 1,
        ]);

        if ($r->hasFile('cover')) {
            $type->cover_path = $r->file('cover')->store('types', 'public');
        }

        $type->save();
        $this->log('type.create', $type, ['base_price' => $d['base_price']]);

        return back()->with('ok', "Tipe {$type->name} ditambahkan.");
    }

    public function typeUpdate(Request $r, VillaType $type)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100|unique:villa_types,name,'.$type->id,
            'subtitle' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1500',
            'base_price' => 'required|integer|min:1',
            'specs' => 'nullable|string|max:1000',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $type->fill([
            'name' => $d['name'],
            'subtitle' => $d['subtitle'] ?? null,
            'description' => $d['description'] ?? null,
            'base_price' => $d['base_price'],
            'specs' => $this->parseSpecs($d['specs'] ?? ''),
        ]);

        if ($r->hasFile('cover')) {
            if ($type->cover_path) {
                Storage::disk('public')->delete($type->cover_path);
            }
            $type->cover_path = $r->file('cover')->store('types', 'public');
        }

        $type->save();
        $this->log('type.update', $type, ['base_price' => $d['base_price']]);

        return back()->with('ok', "Tipe {$type->name} disimpan.");
    }

    public function typeDestroy(VillaType $type)
    {
        if (Villa::where('villa_type_id', $type->id)->exists()) {
            $msg = "Tipe {$type->name} tidak bisa dihapus karena masih dipakai oleh unit villa.";

            return request()->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('err', $msg);
        }

        if ($type->cover_path) {
            Storage::disk('public')->delete($type->cover_path);
        }

        $name = $type->name;
        $this->log('type.delete', $type, ['name' => $name]);
        $type->delete();

        return back()->with('ok', "Tipe {$name} dihapus.");
    }

    private function parseSpecs(string $raw): array
    {
        return collect(preg_split('/\R/', $raw))
            ->map(fn ($l) => array_map('trim', array_pad(explode(':', $l, 2), 2, '')))
            ->filter(fn ($p) => $p[0] !== '' && $p[1] !== '')
            ->values()
            ->all();
    }

    private function typeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tipe-villa';
        $slug = $base;
        for ($i = 2; VillaType::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    // ---------------- Transaksi ----------------
    public function bookings(Request $r)
    {
        $q = Booking::with(['villa', 'installments'])->latest();
        if ($mode = $r->query('mode')) {
            if (in_array($mode, ['buy', 'revenue_share'], true)) {
                $q->where('ownership_mode', $mode);
            }
        }
        if ($s = $r->query('status')) {
            $q->where('status', $s);
        }
        if ($k = trim((string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('code', 'like', "%$k%")->orWhere('buyer_name', 'like', "%$k%")->orWhere('buyer_phone', 'like', "%$k%"));
        }

        $bookings = $q->paginate(20)->withQueryString();

        $waListUrls = $bookings->getCollection()->mapWithKeys(fn ($b) => [
            $b->id => $this->waLink($b->buyer_phone, $this->buildBookingWaMessage($b)),
        ]);

        return view('admin.bookings', [
            'bookings' => $bookings,
            'waListUrls' => $waListUrls,
            'statuses' => BookingStatus::cases(),
            'mode' => $mode ?? '',
            'countsByMode' => [
                'all' => Booking::count(),
                'buy' => Booking::where('ownership_mode', 'buy')->count(),
                'revenue_share' => Booking::where('ownership_mode', 'revenue_share')->count(),
            ],
        ]);
    }

    public function booking(Booking $booking)
    {
        $booking->load(['villa.type', 'user', 'installments.payments']);

        $waBookingUrl = $this->waLink($booking->buyer_phone, $this->buildBookingWaMessage($booking));

        $waInstallmentUrls = $booking->installments->mapWithKeys(fn ($i) => [
            $i->id => $this->waLink($booking->buyer_phone, $this->buildInstallmentWaMessage($booking, $i)),
        ]);

        return view('admin.booking', [
            'booking' => $booking,
            'waBookingUrl' => $waBookingUrl,
            'waInstallmentUrls' => $waInstallmentUrls,
        ]);
    }

    public function cancel(Request $r, Booking $booking, BookingService $svc)
    {
        $d = $r->validate(['reason' => 'required|string|max:200', 'refund' => 'nullable|integer|min:0']);

        return $this->run(fn () => $svc->cancel($booking, $d['reason'], (int) ($d['refund'] ?? 0)), 'booking.cancel', $booking, 'Pemesanan dibatalkan.');
    }

    public function ppjb(Booking $booking, BookingService $svc)
    {
        return $this->run(fn () => $svc->markPpjb($booking), 'booking.ppjb', $booking, 'PPJB dicatat. Unit ditandai terjual.');
    }

    public function pay(Request $r, Installment $installment, PaymentService $pay)
    {
        $d = $r->validate(['amount' => 'required|integer|min:1', 'method' => 'required|in:cash,transfer', 'note' => 'nullable|string|max:200']);
        $booking = $installment->booking;
        if ($installment->status === InstallmentStatus::Cancelled || ! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Reserved], true)) {
            return back()->with('err', 'Pemesanan ini tidak menerima pembayaran lagi.');
        }

        return $this->run(fn () => $pay->recordManual($installment, (int) $d['amount'], $r->user(), $d['method'], $d['note'] ?? null),
            'payment.manual', $booking, 'Pembayaran dicatat.', ['amount' => $d['amount'], 'tagihan' => $installment->label]);
    }

    // ---------------- Laporan ----------------
    public function report(Request $r, ReportService $reports)
    {
        $year = (int) $r->query('year', now()->year);
        $month = (int) $r->query('month', now()->month);
        abort_unless($month >= 1 && $month <= 12 && $year >= 2020 && $year <= 2100, 404);

        return view('admin.report', [
            'year' => $year, 'month' => $month, 's' => $reports->summary($year, $month), 'recap' => $reports->salesRecap($year, $month),
            'expenses' => Expense::with('category')->whereYear('spent_at', $year)->whereMonth('spent_at', $month)->orderBy('spent_at')->get(),
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function expenseStore(Request $r)
    {
        $d = $r->validate(['expense_category_id' => 'required|exists:expense_categories,id', 'spent_at' => 'required|date', 'description' => 'required|string|max:200', 'amount' => 'required|integer|min:1']);
        $this->log('expense.create', Expense::create($d + ['created_by' => $r->user()->id]), ['amount' => $d['amount']]);

        return back()->with('ok', 'Pengeluaran dicatat.');
    }

    public function expenseDelete(Expense $expense)
    {
        $this->log('expense.delete', $expense, ['amount' => $expense->amount, 'description' => $expense->description]);
        $expense->delete();

        return back()->with('ok', 'Pengeluaran dihapus.');
    }

    // ---------------- Pengaturan ----------------
    private const SETTING_FIELDS = [
        'villa_name' => ['Nama kawasan', 'text'], 'contact_phone' => ['WhatsApp kontak (62812…) untuk tombol survei', 'text'],
        'booking_fee' => ['Booking fee (Rp)', 'number'], 'dp_percent' => ['DP skema bertahap (% dari harga setelah penyesuaian)', 'number'],
        'dp_days' => ['Batas bayar DP / pelunasan tunai (H+ hari setelah booking fee)', 'number'], 'hold_hours' => ['Unit ditahan menunggu booking fee (jam)', 'number'],
        'markup_3_months' => ['Penyesuaian harga skema 3 bulan (%)', 'number'], 'markup_6_months' => ['Penyesuaian harga skema 6 bulan (%)', 'number'],
    ];

    public function settings()
    {
        return view('admin.settings', ['fields' => self::SETTING_FIELDS, 'values' => collect(self::SETTING_FIELDS)->map(fn ($f, $k) => Setting::get($k))->all()]);
    }

    public function settingsSave(Request $r)
    {
        foreach (self::SETTING_FIELDS as $k => [$label, $type]) {
            $v = $r->input($k);
            Setting::put($k, match (true) {
                $type === 'number' => max(0, (int) $v),
                $k === 'contact_phone' => Phone::normalize((string) $v),
                default => trim((string) $v),
            });
        }
        $this->log('settings.save');

        return back()->with('ok', 'Pengaturan disimpan. Berlaku untuk pemesanan baru.');
    }

    // ---------------- WhatsApp Helpers ----------------
    private function waLink(?string $phone, string $message): string
    {
        $num = Phone::normalize((string) $phone);

        return 'https://wa.me/'.$num.'?text='.rawurlencode($message);
    }

    private function buildBookingWaMessage(Booking $booking): string
    {
        $villaName = Setting::get('villa_name', 'Lanskap Resort');
        $modeLabel = ($booking->ownership_mode ?? 'buy') === 'revenue_share' ? 'Ikut Bagi Hasil' : 'Beli Villa';
        $rp = fn ($n) => Money::rupiah($n);

        $nextBill = $booking->installments
            ->filter(fn ($i) => in_array($i->status->value, ['unpaid', 'partial', 'overdue'], true))
            ->sortBy('due_date')
            ->first();

        $header = "*{$villaName} — {$booking->code}*\n"
            ."Yth. Bpk/Ibu *{$booking->buyer_name}*,\n";

        return match ($booking->status->value) {
            'pending' => $header."\n"
                ."Terima kasih telah melakukan pemesanan unit *{$booking->villa->name}* ({$modeLabel}).\n"
                ."Status saat ini: *Menunggu Pembayaran Awal / Booking Fee*.\n\n"
                .($nextBill ? "Tagihan aktif: *{$nextBill->label}* sebesar *{$rp($nextBill->remaining())}*\nJatuh tempo: *{$nextBill->due_date->format('d/m/Y')}*\n\n" : '')
                .'Mohon segera menyelesaikan pembayaran agar unit tetap terkunci atas nama Anda. Terima kasih.',

            'reserved' => $header."\n"
                ."Terima kasih, pembayaran awal Anda untuk unit *{$booking->villa->name}* ({$modeLabel}) telah kami terima.\n\n"
                ."Ringkasan cicilan:\n"
                ."• Total Harga: {$rp($booking->total_price)}\n"
                ."• Terbayar: *{$rp($booking->paid_amount)}*\n"
                ."• Sisa: *{$rp($booking->outstanding())}*\n\n"
                .($nextBill
                    ? ($nextBill->status->value === 'overdue'
                        ? "⚠️ *Pengingat:* Tagihan *{$nextBill->label}* sebesar *{$rp($nextBill->remaining())}* telah *melewati jatuh tempo* ({$nextBill->due_date->format('d/m/Y')}). Mohon segera dilunasi ya."
                        : "Tagihan berikutnya: *{$nextBill->label}* sebesar *{$rp($nextBill->remaining())}* dengan jatuh tempo *{$nextBill->due_date->format('d/m/Y')}*.")
                    : 'Saat ini tidak ada tagihan aktif.')
                ."\n\nTerima kasih atas kerja samanya.",

            'paid' => $header."\n"
                ."*PEMBAYARAN LUNAS*\n"
                ."Seluruh pembayaran untuk unit *{$booking->villa->name}* ({$modeLabel}) sebesar *{$rp($booking->total_price)}* telah kami terima sepenuhnya.\n\n"
                .($booking->ppjb_at
                    ? "PPJB telah dicatat pada tanggal *{$booking->ppjb_at->format('d/m/Y')}*."
                    : 'Tim kami akan segera menghubungi Anda untuk jadwal penandatanganan *PPJB*.')
                ."\n\nTerima kasih telah mempercayai {$villaName}.",

            'cancelled' => $header."\n"
                ."Pemesanan unit *{$booking->villa->name}* ({$modeLabel}) telah *DIBATALKAN*.\n"
                ."Alasan: {$booking->cancel_reason}\n"
                .($booking->refund_amount > 0 ? "Nominal refund: *{$rp($booking->refund_amount)}*\n" : '')
                ."\nJika ada pertanyaan lebih lanjut, silakan balas pesan ini.",

            default => $header."\nInformasi pemesanan unit *{$booking->villa->name}* ({$modeLabel}).",
        };
    }

    private function buildInstallmentWaMessage(Booking $booking, Installment $i): string
    {
        $villaName = Setting::get('villa_name', 'Lanskap Resort');
        $rp = fn ($n) => Money::rupiah($n);
        $st = $i->status->value;

        $base = "*{$villaName}*\n"
            ."Kode: {$booking->code} · Unit: {$booking->villa->name}\n"
            ."Yth. Bpk/Ibu *{$booking->buyer_name}*,\n\n";

        return match ($st) {
            'paid' => "*BUKTI PEMBAYARAN {$i->label}*\n"
                .$base
                ."Terima kasih, pembayaran *{$i->label}* sebesar *{$rp($i->amount)}* telah *LUNAS*.\n"
                ."Total terbayar saat ini: *{$rp($booking->paid_amount)}* dari {$rp($booking->total_price)}.\n"
                ."Sisa kewajiban: *{$rp($booking->outstanding())}*\n\n"
                .'Simpan pesan ini sebagai bukti pembayaran sah.',

            'partial' => "*PEMBAYARAN SEBAGIAN {$i->label}*\n"
                .$base
                ."Pembayaran sebagian untuk *{$i->label}* telah kami terima.\n"
                ."• Total Tagihan: {$rp($i->amount)}\n"
                ."• Sisa yang belum dibayar: *{$rp($i->remaining())}*\n"
                ."• Jatuh tempo: *{$i->due_date->format('d/m/Y')}*\n\n"
                .'Mohon melunasi sisanya sebelum tanggal jatuh tempo. Terima kasih.',

            'overdue' => "*PENGINGAT JATUH TEMPO — {$i->label}*\n"
                .$base
                ."Tagihan *{$i->label}* sebesar *{$rp($i->remaining())}* telah *melewati jatuh tempo* pada *{$i->due_date->format('d/m/Y')}*.\n\n"
                .'Mohon segera melakukan pembayaran atau konfirmasi jika sudah transfer agar dapat kami verifikasi. Terima kasih.',

            default => "*TAGIHAN {$i->label}*\n"
                .$base
                ."Kami informasikan tagihan *{$i->label}* sebesar *{$rp($i->remaining())}* dengan jatuh tempo *{$i->due_date->format('d/m/Y')}*.\n\n"
                .'Jika sudah melakukan pembayaran, silakan kirim bukti transfer melalui pesan ini. Terima kasih.',
        };
    }

    // ---------------- util ----------------
    private function run(\Closure $fn, string $action, $subject, string $okMsg, array $props = [])
    {
        try {
            $fn();
        } catch (BookingException $e) {
            return back()->with('err', $e->getMessage());
        }
        $this->log($action, $subject, $props);

        return back()->with('ok', $okMsg);
    }

    private function slug(string $code, string $name): string
    {
        $base = Str::slug("$name $code");
        $slug = $base;
        for ($i = 2; Villa::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    private function log(string $action, $subject = null, array $props = []): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'action' => $action,
            'subject_type' => $subject ? $subject::class : null, 'subject_id' => $subject?->getKey(),
            'properties' => $props ?: null, 'ip_address' => request()->ip(),
        ]);
    }
}