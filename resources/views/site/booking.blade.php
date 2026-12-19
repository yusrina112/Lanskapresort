@extends('layouts.site')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $st = $booking->status;
  $payable = in_array($st->value, ['pending', 'reserved']);
  $isShare = ($booking->ownership_mode ?? 'buy') === 'revenue_share';
@endphp
<div class="mx-auto max-w-3xl px-5 pt-12">
  <p class="text-sm text-ink/60">Kode pemesanan</p>
  <h1 class="font-display text-4xl font-semibold">{{ $booking->code }}</h1>
  <div class="mt-5 rounded-xl bg-spruce-100 p-6">
    <p class="text-lg font-semibold">
      {{ $booking->villa->name }}
      <span class="ml-2 rounded bg-mist px-2.5 py-1 align-middle text-xs font-medium">{{ $st->label() }}</span>
      @if($isShare)
        <span class="ml-1 rounded bg-amber-100 px-2.5 py-1 align-middle text-xs font-semibold text-amber-900">Bagi Hasil</span>
      @else
        <span class="ml-1 rounded bg-white/70 px-2.5 py-1 align-middle text-xs font-semibold text-spruce">Beli Villa</span>
      @endif
    </p>
    <p class="text-sm text-ink/70">{{ $booking->villa->type?->subtitle }} · {{ $booking->scheme->label() }}</p>
    @if($st === \App\Enums\BookingStatus::Pending && $booking->hold_expires_at)
      <p class="mt-3 rounded bg-mist p-3 text-sm">Unit ditahan sampai <b>{{ $booking->hold_expires_at->translatedFormat('d M Y H:i') }}</b>. Bayar booking fee sebelum waktu tersebut agar unit tidak dilepas.</p>
    @endif
    <dl class="mt-4 grid grid-cols-3 gap-3 text-sm">
      <div><dt class="text-ink/60">Harga dasar</dt><dd class="font-semibold">{{ $m($booking->base_price) }}</dd></div>
      <div><dt class="text-ink/60">Total {{ $booking->markup_percent ? "(+{$booking->markup_percent}%)" : '' }}</dt><dd class="font-semibold">{{ $m($booking->total_price) }}</dd></div>
      <div><dt class="text-ink/60">Sisa</dt><dd class="font-semibold">{{ $m($booking->outstanding()) }}</dd></div>
    </dl>
  </div>
  <h2 class="mt-8 font-display text-3xl font-semibold">Jadwal pembayaran</h2>
  <div class="mt-3 space-y-2">
    @foreach($booking->installments as $i)
    <div class="flex items-center justify-between gap-3 rounded-lg border border-spruce/15 p-4">
      <div>
        <p class="font-semibold">{{ $i->label }} · {{ $m($i->amount) }}</p>
        <p class="text-sm text-ink/70">Jatuh tempo {{ $i->due_date->translatedFormat('d M Y') }} · {{ ['unpaid' => 'Belum dibayar', 'overdue' => 'Terlambat', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'][$i->status->value] }}</p>
      </div>
      @if($payable && $i->remaining() > 0 && ! in_array($i->status->value, ['cancelled', 'paid']))
      <form method="post" action="{{ route('booking.pay', [$booking, $i]) }}" data-midtrans-pay>@csrf
        <button type="submit" class="rounded bg-spruce px-4 py-2 text-sm font-medium text-white disabled:opacity-50">Bayar</button>
      </form>
      @endif
    </div>
    @endforeach
  </div>
  <p class="mt-4 text-sm text-ink/70">Kuitansi booking fee diterbitkan setelah pembayaran diterima. Seluruh pembayaran mengikuti jadwal dan ketentuan dalam dokumen transaksi resmi.@if($contact) Hubungi kami melalui <a class="underline" href="https://wa.me/{{ $contact }}">WhatsApp</a> bila ada pertanyaan.@endif</p>
</div>

@php
  $snapJsUrl = config('services.midtrans.is_production')
      ? 'https://app.midtrans.com/snap/snap.js'
      : 'https://app.sandbox.midtrans.com/snap/snap.js';
@endphp
<script src="{{ $snapJsUrl }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
<script>
  document.querySelectorAll('form[data-midtrans-pay]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"]');
      const tokenInput = form.querySelector('input[name="_token"]');
      if (btn) btn.disabled = true;

      try {
        const res = await fetch(form.action, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': tokenInput ? tokenInput.value : '',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });
        const data = await res.json();

        if (!res.ok || !data.snap_token) {
          alert(data.message || 'Gagal memulai pembayaran.');
          if (btn) btn.disabled = false;
          return;
        }

        window.snap.pay(data.snap_token, {
          onSuccess: () => window.location.reload(),
          onPending: () => window.location.reload(),
          onError: () => {
            alert('Pembayaran gagal diproses.');
            if (btn) btn.disabled = false;
          },
          onClose: () => {
            if (btn) btn.disabled = false;
          },
        });
      } catch (err) {
        alert('Koneksi bermasalah. Silakan coba lagi.');
        if (btn) btn.disabled = false;
      }
    });
  });
</script>
@endsection