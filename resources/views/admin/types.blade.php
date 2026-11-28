@extends('layouts.admin')
@section('content')
@php
  $in = 'mt-1 w-full rounded-xl border border-spruce/20 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-ink/40 focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/20';
@endphp
<div>
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Tipe &amp; harga</h1>
  <p class="mt-1 text-sm text-ink/60">Harga dasar dipakai untuk semua unit bertipe tersebut. Perubahan berlaku untuk pemesanan baru.</p>
</div>
<div class="mt-5 space-y-4">
  @foreach($types as $t)
  <form method="post" action="{{ route('admin.type.update', $t) }}" enctype="multipart/form-data" class="rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm">@csrf @method('PUT')
    <div class="mb-4 flex items-center justify-between gap-3 border-b border-spruce/10 pb-3">
      <h2 class="font-display text-xl font-semibold">{{ $t->name }}</h2>
      <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">{{ \App\Support\Money::rupiah($t->base_price) }}</span>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
      <label>Nama tipe<input name="name" value="{{ $t->name }}" required class="{{ $in }}"></label>
      <label>Sub-judul<input name="subtitle" value="{{ $t->subtitle }}" class="{{ $in }}"></label>
      <label>Harga dasar (Rp)<input type="number" name="base_price" value="{{ $t->base_price }}" min="1" required class="{{ $in }}"></label>
      <label>Visualisasi tipe vila<input type="file" name="cover" accept="image/*" class="mt-1 block w-full rounded-xl border border-dashed border-spruce/30 bg-mist/60 p-2.5 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-spruce file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white">@if($t->cover_path)<span class="mt-1 inline-flex items-center gap-1 text-xs text-emerald-700">✔ Sudah ada gambar</span>@endif</label>
      <label class="md:col-span-2">Deskripsi<textarea name="description" rows="2" class="{{ $in }}">{{ $t->description }}</textarea></label>
      <label class="md:col-span-2">Spesifikasi <span class="text-ink/50">(satu baris per item, format <code class="rounded bg-mist px-1">Label: nilai</code>)</span><textarea name="specs" rows="3" class="{{ $in }}">{{ collect($t->specs ?? [])->map(fn ($p) => $p[0].': '.$p[1])->implode("\n") }}</textarea></label>
    </div>
    <button class="mt-4 rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110">Simpan {{ $t->name }}</button>
  </form>
  @endforeach
</div>
@endsection
