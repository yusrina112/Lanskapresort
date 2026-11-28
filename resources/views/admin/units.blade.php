@extends('layouts.admin')
@section('content')
@php
  $in = 'w-full rounded-xl border border-spruce/20 bg-white px-3 py-2 text-sm shadow-sm placeholder:text-ink/40 focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/20';
  $btn = 'rounded-xl bg-spruce px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110';
  $lbl = 'mb-1 block text-xs font-medium text-ink/60';
  $stateLabel = ['available' => 'Tersedia', 'reserved' => 'Dipesan', 'sold' => 'Terjual', 'hidden' => 'Tersembunyi'];
  $stateCls = ['available' => 'bg-emerald-50 text-emerald-700', 'reserved' => 'bg-amber-50 text-amber-700', 'sold' => 'bg-spruce-100 text-spruce', 'hidden' => 'bg-slate-100 text-slate-600'];
@endphp
<div>
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Unit &amp; siteplan</h1>
  <p class="mt-1 text-sm text-ink/60">Kelola gambar siteplan, import massal, dan posisi tiap unit.</p>
</div>

<section class="mt-5 grid gap-4 xl:grid-cols-2">
  <form method="post" action="{{ route('admin.siteplan.save') }}" enctype="multipart/form-data" class="rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm">@csrf
    <h2 class="font-display text-xl font-semibold">Gambar siteplan</h2>
    @if($plan->image_path)<img src="{{ asset('storage/'.$plan->image_path) }}" alt="Siteplan" class="mt-3 max-h-48 w-full rounded-xl border border-spruce/10 object-contain bg-mist">@endif
    <input type="file" name="image" accept="image/*" class="mt-3 block w-full rounded-xl border border-dashed border-spruce/30 bg-mist/60 p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-spruce file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white">
    <p class="mt-3 text-ink/60">Kanvas saat ini <b>{{ $plan->width }} × {{ $plan->height }} px</b>. Koordinat unit (x, y, lebar, tinggi) memakai piksel gambar; mengunggah gambar baru mengatur ukuran kanvas otomatis.</p>
    <button class="mt-4 {{ $btn }}">Simpan siteplan</button>
  </form>

  <form method="post" action="{{ route('admin.unit.import') }}" enctype="multipart/form-data" class="rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm">@csrf
    <h2 class="font-display text-xl font-semibold">Import unit (CSV)</h2>
    <p class="mt-2 text-ink/60">Header: <code class="rounded bg-mist px-1.5 py-0.5">code,name,type,view,x,y,w,h</code>. Kolom <code class="rounded bg-mist px-1.5 py-0.5">type</code> berisi nama tipe (mis. Kayu Senja). Kode yang sudah ada diperbarui.</p>
    <pre class="mt-3 overflow-x-auto rounded-xl bg-ink p-3 text-xs leading-relaxed text-amber-100">code,name,type,view,x,y,w,h
K1,Kayu Senja K1,Kayu Senja,Mountain View,90,80,220,120</pre>
    <input type="file" name="file" accept=".csv,text/csv,text/plain" required class="mt-3 block w-full rounded-xl border border-dashed border-spruce/30 bg-mist/60 p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-spruce file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white">
    <button class="mt-4 {{ $btn }}">Import</button>
  </form>
</section>

<div class="mt-8 flex items-center justify-between"><h2 class="font-display text-2xl font-semibold">Daftar unit</h2><span class="text-sm text-ink/60">{{ count($villas) }} unit</span></div>
<div class="mt-3 space-y-3">
  @foreach($villas as $v)
  @php $s = $v->shape ?? []; $st = $states[$v->id] ?? 'hidden'; @endphp
  <form method="post" action="{{ route('admin.unit.update', $v) }}" class="rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm">
    @csrf @method('PUT')
    <div class="mb-3 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3"><span class="grid h-10 min-w-10 place-items-center rounded-xl bg-spruce px-2 font-display text-sm font-semibold text-white">{{ $v->code }}</span><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $stateCls[$st] ?? $stateCls['hidden'] }}">{{ $stateLabel[$st] ?? $stateLabel['hidden'] }}</span></div>
      <button class="{{ $btn }} !py-2">Simpan</button>
    </div>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
      <label class="col-span-2 xl:col-span-2"><span class="{{ $lbl }}">Nama</span><input name="name" value="{{ $v->name }}" required class="{{ $in }}"></label>
      <label class="col-span-2 xl:col-span-2"><span class="{{ $lbl }}">Tipe</span><select name="villa_type_id" class="{{ $in }}">@foreach($types as $t)<option value="{{ $t->id }}" @selected($t->id === $v->villa_type_id)>{{ $t->name }}</option>@endforeach</select></label>
      <label class="col-span-1 md:col-span-2 xl:col-span-2"><span class="{{ $lbl }}">Pemandangan</span><select name="view" class="{{ $in }}"><option value="">-</option>@foreach($viewNames as $n)<option @selected($n === $v->view)>{{ $n }}</option>@endforeach</select></label>
      <label class="col-span-1 md:col-span-2 xl:col-span-2"><span class="{{ $lbl }}">Status</span><select name="status" class="{{ $in }}">@foreach(['available' => 'Aktif', 'hidden' => 'Sembunyikan', 'sold' => 'Terjual'] as $k => $l)<option value="{{ $k }}" @selected($v->status->value === $k)>{{ $l }}</option>@endforeach</select></label>
      @foreach(['x', 'y', 'w', 'h'] as $c)<label><span class="{{ $lbl }}">{{ $c }}</span><input type="number" name="{{ $c }}" value="{{ $s[$c] ?? 0 }}" min="0" class="{{ $in }}"></label>@endforeach
    </div>
  </form>
  @endforeach
</div>

<h2 class="mt-10 font-display text-2xl font-semibold">Tambah unit</h2>
<form method="post" action="{{ route('admin.unit.store') }}" class="mt-3 rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm">@csrf
  <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
    <label class="xl:col-span-1"><span class="{{ $lbl }}">Kode</span><input name="code" required class="{{ $in }}"></label>
    <label class="col-span-2 xl:col-span-2"><span class="{{ $lbl }}">Nama</span><input name="name" required class="{{ $in }}"></label>
    <label class="col-span-2 xl:col-span-2"><span class="{{ $lbl }}">Tipe</span><select name="villa_type_id" class="{{ $in }}">@foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></label>
    <label class="col-span-1 md:col-span-2 xl:col-span-2"><span class="{{ $lbl }}">Pemandangan</span><select name="view" class="{{ $in }}"><option value="">-</option>@foreach($viewNames as $n)<option>{{ $n }}</option>@endforeach</select></label>
    <label class="col-span-1 md:col-span-2 xl:col-span-1"><span class="{{ $lbl }}">Status</span><select name="status" class="{{ $in }}"><option value="available">Aktif</option><option value="hidden">Sembunyikan</option></select></label>
    @foreach(['x' => 50, 'y' => 50, 'w' => 200, 'h' => 120] as $c => $d)<label><span class="{{ $lbl }}">{{ $c }}</span><input type="number" name="{{ $c }}" value="{{ $d }}" min="0" class="{{ $in }}"></label>@endforeach
  </div>
  <button class="mt-4 {{ $btn }}">Tambah unit</button>
</form>
@endsection
