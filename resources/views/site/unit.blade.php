@extends('layouts.site')
@section('title', $villa->name.' · Lanskap Resort')
@section('content')
@php $m = fn ($n) => \App\Support\Money::rupiah($n); $t = $villa->type; @endphp
<div class="mx-auto grid max-w-6xl gap-10 px-5 pt-10 lg:grid-cols-[3fr_2fr]" x-data='{s:"cash", plans:@json($plans)}'>
  <div>
    <a href="{{ route('home') }}#siteplan" class="text-sm text-lantern-dark hover:underline">← Kembali ke siteplan</a>
    <p class="mt-4 text-sm font-semibold text-lantern-dark">{{ $t?->subtitle }} · Unit {{ $villa->code }}</p>
    <h1 class="font-display text-5xl font-semibold">{{ $villa->name }}</h1>
    @if($villa->view)<p class="mt-1 text-lg text-ink/80">{{ $villa->view }}</p>@endif
    <div class="mt-6 overflow-hidden rounded-xl bg-spruce-200">@if($t?->cover_path)<img src="{{ asset('storage/'.$t->cover_path) }}" alt="Visualisasi {{ $t->name }}" class="w-full object-cover">@else<div class="grid min-h-[15rem] place-items-center text-ink/60">Visualisasi tipe vila</div>@endif</div>
    <p class="mt-6 max-w-2xl leading-relaxed">{{ $t?->description }}</p>
    <dl class="mt-5 max-w-lg space-y-1.5 text-sm">@foreach($t?->specs ?? [] as [$k, $v])<div class="flex justify-between gap-4 border-b border-spruce/10 pb-1.5"><dt class="text-ink/70">{{ $k }}</dt><dd class="font-medium">{{ $v }}</dd></div>@endforeach</dl>
    <p class="mt-6 text-sm text-ink/70">Skema kepemilikan leasehold 20 tahun dengan Perjanjian Pengikatan Jual Beli (PPJB) di hadapan notaris.</p>
  </div>

  <aside class="h-fit rounded-xl bg-spruce-100 p-6 lg:sticky lg:top-20">
    <p class="text-sm text-ink/70">Harga vila</p>
    <p class="font-display text-4xl font-semibold">{{ $m($villa->price()) }}</p>
    @if(! $available)
      <p class="mt-4 rounded bg-mist p-3 text-sm">Unit ini sedang dipesan atau sudah terjual. <a class="underline" href="{{ route('home') }}#siteplan">Pilih unit lain</a>.</p>
    @else
      <div class="mt-5">
        <label class="text-sm font-medium">Skema pembayaran</label>
        <select x-model="s" class="mt-1 w-full rounded border border-spruce/20 bg-mist px-3 py-2">
          @foreach(\App\Enums\Scheme::cases() as $sc)<option value="{{ $sc->value }}">{{ $sc->label() }}</option>@endforeach
        </select>
        <template x-if="plans[s]">
          <div class="mt-4">
            <p class="text-sm text-ink/70">Total <span x-show="plans[s].markup>0" x-text="`(+${plans[s].markup}%)`"></span></p>
            <p class="font-display text-3xl font-semibold" x-text="'Rp ' + plans[s].total.toLocaleString('id-ID')"></p>
            <table class="mt-3 w-full text-left text-sm"><tbody><template x-for="r in plans[s].rows" :key="r.label"><tr class="border-t border-spruce/15"><td class="py-1.5 pr-2">
              <span x-text="r.label"></span><span class="block text-xs text-ink/60" x-text="r.when"></span></td><td class="py-1.5 text-right" x-text="'Rp ' + r.amount.toLocaleString('id-ID')"></td></tr></template></tbody></table>
          </div>
        </template>
      </div>
      @auth
      <form method="post" action="{{ route('booking.store', $villa) }}" class="mt-5 space-y-3">
        @csrf
        <input type="hidden" name="scheme" :value="s">
        <label class="block text-sm">Nama pembeli<input name="buyer_name" value="{{ old('buyer_name', auth()->user()->name) }}" required class="mt-1 w-full rounded border border-spruce/20 bg-mist px-3 py-2"></label>
        <label class="block text-sm">Nomor WhatsApp<input name="buyer_phone" value="{{ old('buyer_phone', auth()->user()->phone) }}" required placeholder="0812…" class="mt-1 w-full rounded border border-spruce/20 bg-mist px-3 py-2"></label>
        <label class="block text-sm">Catatan (opsional)<textarea name="buyer_notes" rows="2" class="mt-1 w-full rounded border border-spruce/20 bg-mist px-3 py-2">{{ old('buyer_notes') }}</textarea></label>
        <button class="w-full rounded bg-spruce py-3 font-medium text-white">Pesan unit &amp; bayar booking fee {{ $m($fee) }}</button>
        <p class="text-xs text-ink/60">Unit ditahan {{ \App\Models\Setting::get('hold_hours', 24) }} jam sampai booking fee dibayar.</p>
      </form>
      @else
      <a href="{{ route('login') }}" class="mt-5 block rounded bg-spruce py-3 text-center font-medium text-white">Masuk dengan Google untuk memesan</a>
      @endauth
    @endif
  </aside>
</div>
@endsection
