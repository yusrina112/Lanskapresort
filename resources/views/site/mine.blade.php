@extends('layouts.site')
@section('content')
<div class="mx-auto max-w-3xl px-5 pt-12">
  <h1 class="font-display text-4xl font-semibold">Pesanan saya</h1>
  <div class="mt-6 space-y-3">
    @forelse($bookings as $b)
    <a href="{{ route('booking.show', $b) }}" class="flex items-center justify-between rounded-lg bg-spruce-100 p-5">
      <div><p class="font-semibold">{{ $b->villa->name }} <span class="text-sm font-normal text-ink/60">{{ $b->code }}</span></p><p class="text-sm text-ink/70">{{ $b->scheme->label() }} · {{ \App\Support\Money::rupiah($b->total_price) }}</p></div>
      <span class="rounded bg-mist px-2.5 py-1 text-xs font-medium">{{ $b->status->label() }}</span>
    </a>
    @empty<p class="text-ink/70">Belum ada pesanan. <a class="underline" href="{{ route('home') }}#vila">Lihat pilihan vila</a>.</p>@endforelse
  </div>
</div>
@endsection
