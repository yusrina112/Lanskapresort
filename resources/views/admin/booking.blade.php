@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $st = $booking->status->value;
  $in = 'w-full rounded-xl border border-spruce/20 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-ink/40 focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/20';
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
@endphp
<a href="{{ route('admin.bookings') }}" class="inline-flex items-center gap-1 text-sm text-ink/60 transition hover:text-spruce">
  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>Transaksi
</a>
<div class="mt-2 flex flex-wrap items-center gap-3">
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">{{ $booking->code }}</h1>
  <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $pill($st) }}">{{ $booking->status->label() }}</span>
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
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Unit</dt><dd class="text-right font-medium">{{ $booking->villa->name }} · {{ $booking->villa->view }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Skema</dt><dd class="text-right">{{ $booking->scheme->label() }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Harga dasar</dt><dd class="text-right">{{ $m($booking->base_price) }} @if($booking->markup_percent)<span class="text-amber-700">(+{{ $booking->markup_percent }}%)</span>@endif</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Pembeli</dt><dd class="text-right font-medium">{{ $booking->buyer_name }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Kontak</dt><dd class="text-right"><a class="text-spruce hover:underline" href="https://wa.me/{{ $booking->buyer_phone }}">{{ $booking->buyer_phone }}</a><span class="block break-all text-ink/60">{{ $booking->user->email }}</span></dd></div>
      @if($booking->buyer_notes)<div class="flex justify-between gap-4"><dt class="text-ink/60">Catatan</dt><dd class="text-right">{{ $booking->buyer_notes }}</dd></div>@endif
      <div class="flex justify-between gap-4"><dt class="text-ink/60">Dibuat</dt><dd class="text-right text-ink/70">{{ $booking->created_at->format('d/m/Y H:i') }}@if($booking->ppjb_at)<span class="block">PPJB {{ $booking->ppjb_at->format('d/m/Y') }}</span>@endif</dd></div>
    </dl>

    @if($st === 'cancelled')
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-red-800">Dibatalkan: {{ $booking->cancel_reason }} · refund {{ $m($booking->refund_amount) }}</div>
    @endif

    @if($st === 'paid')
    <form method="post" action="{{ route('admin.booking.ppjb', $booking) }}" class="mt-5" onsubmit="return confirm('Catat PPJB sudah ditandatangani? Unit akan ditandai terjual.')">@csrf
      <button class="w-full rounded-xl bg-spruce px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 sm:w-auto">Catat PPJB ditandatangani</button>
    </form>
    @endif

    @if(in_array($st, ['pending', 'reserved', 'paid']))
    <form method="post" action="{{ route('admin.booking.cancel', $booking) }}" class="mt-6 space-y-3 rounded-xl border border-red-100 bg-red-50/40 p-4" onsubmit="return confirm('Batalkan pemesanan ini?')">@csrf
      <p class="font-semibold text-red-800">Batalkan pemesanan</p>
      <input name="reason" required placeholder="Alasan pembatalan" class="{{ $in }}">
      <label class="block text-ink/70">Refund (maks {{ $m($booking->paid_amount) }})<input type="number" name="refund" min="0" max="{{ $booking->paid_amount }}" value="0" class="mt-1 {{ $in }}"></label>
      <button class="rounded-xl bg-red-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-800">Batalkan</button>
    </form>
    @endif
  </section>

  <section class="rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm">
    <h2 class="font-display text-xl font-semibold">Tagihan &amp; pembayaran</h2>
    <div class="mt-4 space-y-3">
    @foreach($booking->installments as $i)
      <div class="rounded-xl border border-spruce/10 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="font-semibold">{{ $i->label }}</p>
          <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $ipill($i->status->value) }}">{{ $i->status->value }}</span>
        </div>
        <div class="mt-1 flex justify-between gap-3 text-ink/70"><span>{{ $m($i->amount) }}</span><span>Jatuh tempo {{ $i->due_date->format('d/m/Y') }}</span></div>
        @foreach($i->payments->filter(fn ($p) => $p->status->value === 'paid') as $p)
        <p class="mt-2 flex items-start gap-2 text-ink/70"><svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg><span>{{ $m($p->amount) }} · {{ $p->method }} · {{ $p->paid_at->format('d/m/Y H:i') }} {{ $p->note }}</span></p>
        @endforeach
        @if($i->remaining() > 0 && in_array($st, ['pending', 'reserved']) && $i->status->value !== 'cancelled')
        <form method="post" action="{{ route('admin.installment.pay', $i) }}" class="mt-3 grid gap-2 border-t border-spruce/10 pt-3 sm:grid-cols-[9rem_7rem_1fr_auto]">@csrf
          <input type="number" name="amount" value="{{ $i->remaining() }}" min="1" max="{{ $i->remaining() }}" class="{{ $in }}">
          <select name="method" class="{{ $in }}"><option value="transfer">Transfer</option><option value="cash">Cash</option></select>
          <input name="note" placeholder="Catatan" class="{{ $in }}">
          <button class="rounded-xl bg-spruce px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110">Catat bayar</button>
        </form>
        @endif
      </div>
    @endforeach
    </div>
  </section>
</div>
@endsection
