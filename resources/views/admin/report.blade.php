@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $in = 'rounded-xl border border-spruce/20 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-ink/40 focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/20';
  $kpis = [
    ['Pemasukan bersih', $m($s['revenue']), 'text-emerald-700'], ['Pengeluaran', $m($s['expenses']), 'text-amber-700'],
    [$s['profit'] >= 0 ? 'Laba' : 'Rugi', $m($s['profit']), $s['profit'] >= 0 ? 'text-spruce' : 'text-red-700'], ['Unit dipesan bulan ini', $s['units_reserved'], 'text-ink'],
  ];
@endphp
<div class="print:hidden">
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Laporan</h1>
  <p class="mt-1 text-sm text-ink/60">Untung rugi dan rekapitulasi penjualan per bulan.</p>
  <form class="mt-5 flex flex-wrap items-end gap-3 rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm">
    <select name="month" class="{{ $in }} min-w-[9rem] flex-1 sm:flex-none">@for($i = 1; $i <= 12; $i++)<option value="{{ $i }}" @selected($i === $month)>{{ \Illuminate\Support\Carbon::create(null, $i, 1)->locale('id')->translatedFormat('F') }}</option>@endfor</select>
    <input type="number" name="year" value="{{ $year }}" class="{{ $in }} w-28">
    <button class="rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110">Tampilkan</button>
    <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-amber-400 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-900 transition hover:bg-amber-100 sm:ml-auto">
      <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>Cetak rekapitulasi penjualan
    </button>
  </form>
</div>

<div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  @foreach($kpis as [$l, $v, $c])
  <div class="rounded-2xl border border-spruce/10 bg-white p-5 shadow-sm print:shadow-none"><p class="text-sm text-ink/60">{{ $l }}</p><p class="mt-2 font-display text-2xl font-semibold tracking-tight sm:text-3xl {{ $c }}">{{ $v }}</p></div>
  @endforeach
</div>

<h2 class="mt-8 font-display text-2xl font-semibold sm:text-3xl">Rekapitulasi penjualan {{ $s['period'] }}</h2>
<div class="mt-3 overflow-x-auto rounded-2xl border border-spruce/10 bg-white shadow-sm print:shadow-none">
  <table class="w-full min-w-[40rem] text-left text-sm">
    <thead class="bg-mist text-xs uppercase tracking-wide text-ink/60"><tr><th class="px-4 py-3 font-semibold">Tanggal</th><th class="px-4 py-3 font-semibold">Kode</th><th class="px-4 py-3 font-semibold">Unit</th><th class="px-4 py-3 font-semibold">Pembeli</th><th class="px-4 py-3 font-semibold">Tagihan</th><th class="px-4 py-3 font-semibold">Metode</th><th class="px-4 py-3 text-right font-semibold">Jumlah</th></tr></thead>
    <tbody class="divide-y divide-spruce/10">
    @forelse($recap as $r)<tr class="hover:bg-mist/70"><td class="px-4 py-3">{{ $r['tanggal'] }}</td><td class="px-4 py-3 font-medium">{{ $r['kode'] }}</td><td class="px-4 py-3">{{ $r['unit'] }}</td><td class="px-4 py-3">{{ $r['pembeli'] }}</td><td class="px-4 py-3">{{ $r['tagihan'] }}</td><td class="px-4 py-3">{{ $r['metode'] }}</td><td class="px-4 py-3 text-right">{{ $m($r['jumlah']) }}</td></tr>
    @empty<tr><td colspan="7" class="px-4 py-12 text-center text-ink/50">Belum ada pembayaran masuk.</td></tr>@endforelse
    </tbody>
    <tfoot class="border-t-2 border-spruce/20 bg-spruce-100/60"><tr class="font-semibold"><td colspan="6" class="px-4 py-3 text-right">Total pembayaran masuk</td><td class="px-4 py-3 text-right">{{ $m($recap->sum('jumlah')) }}</td></tr></tfoot>
  </table>
</div>

<div class="print:hidden">
  <h2 class="mt-8 font-display text-2xl font-semibold sm:text-3xl">Pengeluaran</h2>
  <form method="post" action="{{ route('admin.expense.store') }}" class="mt-3 grid gap-3 rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[9rem_12rem_1fr_10rem_auto]">@csrf
    <input type="date" name="spent_at" value="{{ today()->toDateString() }}" required class="{{ $in }}">
    <select name="expense_category_id" required class="{{ $in }}">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
    <input name="description" required placeholder="Keterangan" class="{{ $in }} sm:col-span-2 lg:col-span-1">
    <input type="number" name="amount" min="1" required placeholder="Jumlah (Rp)" class="{{ $in }}">
    <button class="rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110">Tambah</button>
  </form>
  <div class="mt-3 divide-y divide-spruce/10 overflow-hidden rounded-2xl border border-spruce/10 bg-white text-sm shadow-sm">
  @forelse($expenses as $e)
    <div class="flex items-center justify-between gap-3 p-4">
      <div class="min-w-0"><p class="truncate font-medium">{{ $e->description }}</p><p class="text-xs text-ink/60">{{ $e->spent_at->format('d/m') }} · {{ $e->category->name }}</p></div>
      <div class="flex shrink-0 items-center gap-4"><span class="font-semibold">{{ $m($e->amount) }}</span>
        <form method="post" action="{{ route('admin.expense.delete', $e) }}" onsubmit="return confirm('Hapus pengeluaran ini?')">@csrf @method('DELETE')<button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">Hapus</button></form></div>
    </div>
  @empty
    <p class="p-8 text-center text-ink/50">Belum ada pengeluaran bulan ini.</p>
  @endforelse
  </div>
</div>
@endsection
