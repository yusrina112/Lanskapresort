@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $st = $booking->status->value;
  $isShare = ($booking->ownership_mode ?? 'buy') === 'revenue_share';
  $sigSrc = null;
  if ($isShare && $booking->signature_data) {
      $sigSrc = $booking->signature_type === 'upload'
          ? asset('storage/'.$booking->signature_data)
          : $booking->signature_data;
  }

  $in = 'w-full rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-sm text-ink transition-all duration-200 placeholder:text-ink/35 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $btn = 'inline-flex items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-spruce/20 transition-all duration-200 hover:bg-spruce/90 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60';
  $ddTrigger = 'flex w-full items-center justify-between gap-2 rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-left text-sm text-ink transition-all duration-200 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $ddMenu = 'absolute left-0 z-30 mt-1.5 hidden max-h-60 w-full overflow-y-auto rounded-2xl border border-spruce/15 bg-white p-1.5 shadow-[0_12px_30px_rgb(0,0,0,0.08)]';
  $pill = fn ($v) => match ($v) {
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-200', 'reserved' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'cancelled' => 'bg-red-50 text-red-700 ring-red-200',
    default => 'bg-spruce-100 text-spruce ring-spruce/20',
  };
  $ipill = fn ($v) => match ($v) {
    'paid' => 'bg-emerald-50 text-emerald-700', 'overdue' => 'bg-red-50 text-red-700',
    'partial' => 'bg-amber-50 text-amber-700', default => 'bg-slate-100 text-slate-600',
  };
  $pct = $booking->total_price > 0 ? min(100, round($booking->paid_amount / $booking->total_price * 100)) : 0;
  $payMethods = ['transfer' => 'Transfer', 'cash' => 'Cash'];
@endphp

<a href="{{ route('admin.bookings', $isShare ? ['mode' => 'revenue_share'] : []) }}" class="inline-flex items-center gap-1 text-sm text-ink/60 transition hover:text-spruce">
  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>Transaksi
</a>
<div class="mt-2 flex flex-wrap items-center gap-2.5">
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">{{ $booking->code }}</h1>
  <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $pill($st) }}">{{ $booking->status->label() }}</span>
  @if($isShare)
    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-300">Bagi Hasil</span>
  @else
    <span class="rounded-full bg-spruce-100 px-3 py-1 text-xs font-semibold text-spruce ring-1 ring-inset ring-spruce/20">Beli Villa</span>
  @endif
  <a href="{{ $waBookingUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-3.5 py-1 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
    Chat WA Customer
  </a>
</div>

<div class="mt-5 rounded-2xl border border-spruce/10 bg-white p-5 shadow-sm">
  <div class="grid gap-4 sm:grid-cols-3">
    <div><p class="text-sm text-ink/60">Total</p><p class="font-display text-2xl font-semibold">{{ $m($booking->total_price) }}</p></div>
    <div><p class="text-sm text-ink/60">Terbayar</p><p class="font-display text-2xl font-semibold text-emerald-700">{{ $m($booking->paid_amount) }}</p></div>
    <div><p class="text-sm text-ink/60">Sisa</p><p class="font-display text-2xl font-semibold">{{ $m($booking->outstanding()) }}</p></div>
  </div>
  <div class="mt-4 flex items-center gap-3">
    <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-mist"><div class="h-full rounded-full bg-gradient-to-r from-spruce to-amber-400" style="width: {{ $pct }}%"></div></div>
    <span class="text-sm font-semibold">{{ $pct }}%</span>
  </div>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-2">
  <section class="rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm">
    <h2 class="font-display text-xl font-semibold">Detail pemesanan</h2>
    <dl class="mt-4 space-y-3">
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Jalur</dt><dd class="text-right font-semibold">{{ $isShare ? 'Ikut Bagi Hasil' : 'Beli Villa' }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Unit</dt><dd class="text-right font-medium">{{ $booking->villa->name }} · {{ $booking->villa->view }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Skema</dt><dd class="text-right">{{ $booking->scheme->label() }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Harga dasar</dt><dd class="text-right">{{ $m($booking->base_price) }} @if($booking->markup_percent)<span class="text-amber-700">(+{{ $booking->markup_percent }}%)</span>@endif</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Pemohon</dt><dd class="text-right font-medium">{{ $booking->buyer_name }}</dd></div>
      <div class="flex justify-between gap-4">
        <dt class="text-ink/60">Kontak</dt>
        <dd class="text-right">
          <a class="font-medium text-emerald-700 hover:underline" href="{{ $waBookingUrl }}" target="_blank" rel="noopener">{{ $booking->buyer_phone }} · Kirim WA</a>
          <span class="block break-all text-ink/60">{{ $booking->user->email }}</span>
        </dd>
      </div>
      @if($booking->buyer_notes)<div class="flex justify-between gap-4"><dt class="text-ink/60">Catatan</dt><dd class="text-right">{{ $booking->buyer_notes }}</dd></div>@endif
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Dibuat</dt><dd class="text-right text-ink/70">{{ $booking->created_at->format('d/m/Y H:i') }}@if($booking->ppjb_at)<span class="block">PPJB {{ $booking->ppjb_at->format('d/m/Y') }}</span>@endif</dd></div>
    </dl>

    {{-- Blok Surat Kerja Sama & Tanda Tangan (khusus Bagi Hasil) --}}
    <div class="mt-4 rounded-xl border {{ $isShare ? 'border-amber-300 bg-amber-50/60' : 'border-spruce/15 bg-mist/40' }} p-3.5 text-xs">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="font-semibold uppercase tracking-wider {{ $isShare ? 'text-amber-900' : 'text-spruce' }}">
          {{ $isShare ? 'Surat Kerja Sama Bagi Hasil' : 'Transaksi Beli Villa' }}
        </span>
        @if($isShare)
          <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $booking->agreement_accepted ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
            {{ $booking->agreement_accepted ? 'Disetujui & ditandatangani' : 'Belum disetujui' }}
          </span>
        @else
          <span class="rounded-full bg-white px-2.5 py-0.5 font-medium text-ink/70">Tanpa surat bagi hasil</span>
        @endif
      </div>

      @if($isShare)
        <p class="mt-1.5 text-ink/75">
          Waktu persetujuan: <strong>{{ $booking->agreement_accepted_at?->format('d/m/Y H:i') ?? '-' }}</strong>
          · Input TTD: <strong>{{ ($booking->signature_type ?? 'draw') === 'upload' ? 'File gambar' : 'Kertas TTD langsung' }}</strong>
        </p>
        @if($sigSrc)
          <div class="mt-2.5 rounded-lg border border-spruce/15 bg-white p-2.5">
            <p class="mb-1 text-[11px] font-medium text-ink/60">Tanda tangan pemohon:</p>
            <img src="{{ $sigSrc }}" alt="Tanda tangan {{ $booking->buyer_name }}" class="max-h-28 w-auto object-contain">
          </div>
        @endif
      @endif
    </div>

    @if($st === 'cancelled')
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-red-800">Dibatalkan: {{ $booking->cancel_reason }} · refund {{ $m($booking->refund_amount) }}</div>
    @endif

    @if($st === 'paid')
    <form method="post" action="{{ route('admin.booking.ppjb', $booking) }}" class="mt-5" onsubmit="return confirm('Catat PPJB sudah ditandatangani? Unit akan ditandai terjual.')">@csrf
      <button type="submit" class="{{ $btn }} w-full py-3 sm:w-auto">Catat PPJB ditandatangani</button>
    </form>
    @endif

    @if(in_array($st, ['pending', 'reserved', 'paid']))
    <form method="post" action="{{ route('admin.booking.cancel', $booking) }}" class="mt-6 space-y-3 rounded-xl border border-red-100 bg-red-50/40 p-4" onsubmit="return confirm('Batalkan pemesanan ini?')">@csrf
      <p class="font-semibold text-red-800">Batalkan pemesanan</p>
      <input name="reason" required placeholder="Alasan pembatalan" class="{{ $in }}">
      <label class="block text-ink/70">Refund (maks {{ $m($booking->paid_amount) }})<input type="number" name="refund" min="0" max="{{ $booking->paid_amount }}" value="0" class="mt-1 {{ $in }}"></label>
      <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:bg-red-800 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">Batalkan</button>
    </form>
    @endif
  </section>

  <section class="rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm">
    <h2 class="font-display text-xl font-semibold">Tagihan & pembayaran</h2>
    <div class="mt-4 space-y-3">
    @foreach($booking->installments as $i)
      <div class="rounded-xl border border-spruce/10 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="font-semibold">{{ $i->label }}</p>
          <div class="flex items-center gap-2">
            <a href="{{ $waInstallmentUrls[$i->id] ?? '#' }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-0.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
              @if($i->status->value === 'paid')
                Kirim Bukti WA
              @elseif($i->status->value === 'overdue')
                Tagih WA (Telat)
              @else
                Chat WA
              @endif
            </a>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $ipill($i->status->value) }}">{{ $i->status->value }}</span>
          </div>
        </div>
        <div class="mt-1 flex justify-between gap-3 text-ink/70"><span>{{ $m($i->amount) }}</span><span>Jatuh tempo {{ $i->due_date->format('d/m/Y') }}</span></div>
        @foreach($i->payments->filter(fn ($p) => $p->status->value === 'paid') as $p)
        <p class="mt-2 flex items-start gap-2 text-ink/70"><svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg><span>{{ $m($p->amount) }} · {{ $p->method }} · {{ $p->paid_at->format('d/m/Y H:i') }} {{ $p->note }}</span></p>
        @endforeach
        @if($i->remaining() > 0 && in_array($st, ['pending', 'reserved']) && $i->status->value !== 'cancelled')
        <form method="post" action="{{ route('admin.installment.pay', $i) }}" class="mt-3 grid gap-2 border-t border-spruce/10 pt-3 sm:grid-cols-[9rem_8rem_1fr_auto]">@csrf
          <input type="number" name="amount" value="{{ $i->remaining() }}" min="1" max="{{ $i->remaining() }}" class="{{ $in }}">
          <div data-dd class="relative">
            <input type="hidden" name="method" value="transfer">
            <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
              <span data-dd-label class="truncate">Transfer</span>
              <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div data-dd-menu class="{{ $ddMenu }}">
              @foreach($payMethods as $val => $lbl)
                <button type="button" data-dd-option data-value="{{ $val }}" class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $val === 'transfer' ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $lbl }}</button>
              @endforeach
            </div>
          </div>
          <input name="note" placeholder="Catatan" class="{{ $in }}">
          <button type="submit" class="{{ $btn }}">Catat bayar</button>
        </form>
        @endif
      </div>
    @endforeach
    </div>
  </section>
</div>

<script>
(function () {
  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-dd-trigger]');
    if (trigger) {
      e.preventDefault();
      const menu = trigger.closest('[data-dd]').querySelector('[data-dd-menu]');
      const isOpen = !menu.classList.contains('hidden');
      document.querySelectorAll('[data-dd-menu]').forEach(m => m.classList.add('hidden'));
      if (!isOpen) menu.classList.remove('hidden');
      return;
    }
    const opt = e.target.closest('[data-dd-option]');
    if (opt) {
      const box = opt.closest('[data-dd]');
      const val = opt.dataset.value ?? '';
      box.querySelector('input[type="hidden"]').value = val;
      box.querySelector('[data-dd-label]').textContent = opt.textContent.trim();
      box.querySelectorAll('[data-dd-option]').forEach(el => el.classList.remove('bg-spruce/10', 'font-semibold', 'text-spruce'));
      opt.classList.add('bg-spruce/10', 'font-semibold', 'text-spruce');
      box.querySelector('[data-dd-menu]').classList.add('hidden');
      return;
    }
    if (!e.target.closest('[data-dd]')) {
      document.querySelectorAll('[data-dd-menu]').forEach(m => m.classList.add('hidden'));
    }
  });

  document.addEventListener('submit', function (e) {
    const form = e.target.closest('form');
    if (!form) return;
    const btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
    if (btn && !btn.disabled) {
      btn.disabled = true;
      btn.innerHTML = '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent"></span><span>Memproses...</span>';
    }
  });
})();
</script>
@endsection