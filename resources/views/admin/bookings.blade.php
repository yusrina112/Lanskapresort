@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $in = 'w-full rounded-xl border border-spruce/20 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-ink/40 focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/20';
  $pill = fn ($v) => match ($v) {
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-200', 'reserved' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'cancelled' => 'bg-red-50 text-red-700 ring-red-200',
    default => 'bg-spruce-100 text-spruce ring-spruce/20',
  };
@endphp
<div>
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Transaksi</h1>
  <p class="mt-1 text-sm text-ink/60">Semua pemesanan unit beserta status pembayarannya.</p>
</div>

<form class="mt-5 grid gap-3 rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:grid-cols-[1fr_14rem_auto]">
  <input name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, atau no. HP" class="{{ $in }}">
  <select name="status" class="{{ $in }}"><option value="">Semua status</option>@foreach($statuses as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach</select>
  <button class="rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110">Cari</button>
</form>

{{-- Desktop: tabel --}}
<div class="mt-4 hidden overflow-hidden rounded-2xl border border-spruce/10 bg-white shadow-sm md:block">
  <table class="w-full text-left text-sm">
    <thead class="bg-mist text-xs uppercase tracking-wide text-ink/60"><tr><th class="px-4 py-3 font-semibold">Kode</th><th class="px-4 py-3 font-semibold">Pembeli</th><th class="px-4 py-3 font-semibold">Unit</th><th class="px-4 py-3 font-semibold">Skema</th><th class="px-4 py-3 text-right font-semibold">Total</th><th class="px-4 py-3 text-right font-semibold">Sisa</th><th class="px-4 py-3 font-semibold">Status</th></tr></thead>
    <tbody class="divide-y divide-spruce/10">
    @forelse($bookings as $b)
      <tr class="transition hover:bg-mist/70">
        <td class="px-4 py-3"><a class="font-semibold text-spruce hover:underline" href="{{ route('admin.booking', $b) }}">{{ $b->code }}</a></td>
        <td class="px-4 py-3">{{ $b->buyer_name }}</td>
        <td class="px-4 py-3">{{ $b->villa->code }}</td>
        <td class="px-4 py-3 text-ink/70">{{ $b->scheme->label() }}</td>
        <td class="px-4 py-3 text-right">{{ $m($b->total_price) }}</td>
        <td class="px-4 py-3 text-right font-medium">{{ $m($b->outstanding()) }}</td>
        <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $pill($b->status->value) }}">{{ $b->status->label() }}</span></td>
      </tr>
    @empty
      <tr><td colspan="7" class="px-4 py-12 text-center text-ink/50">Tidak ada transaksi.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>

{{-- Mobile: kartu --}}
<div class="mt-4 space-y-3 md:hidden">
  @forelse($bookings as $b)
  <a href="{{ route('admin.booking', $b) }}" class="block rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm active:bg-mist">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0"><p class="font-semibold text-spruce">{{ $b->code }}</p><p class="truncate text-sm">{{ $b->buyer_name }}</p></div>
      <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $pill($b->status->value) }}">{{ $b->status->label() }}</span>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
      <div><p class="text-xs text-ink/50">Unit · Skema</p><p>{{ $b->villa->code }} · {{ $b->scheme->label() }}</p></div>
      <div class="text-right"><p class="text-xs text-ink/50">Sisa tagihan</p><p class="font-semibold">{{ $m($b->outstanding()) }}</p></div>
    </div>
  </a>
  @empty
  <p class="rounded-2xl border border-spruce/10 bg-white p-8 text-center text-sm text-ink/50">Tidak ada transaksi.</p>
  @endforelse
</div>
<div class="mt-5">{{ $bookings->links() }}</div>
@endsection
