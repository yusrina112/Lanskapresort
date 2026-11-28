@extends('layouts.base')
@section('title', 'Admin · Lanskap Resort')
@section('body')
@php $nav = ['admin.dashboard' => 'Dashboard', 'admin.units' => 'Unit & siteplan', 'admin.types' => 'Tipe & harga', 'admin.bookings' => 'Transaksi', 'admin.report' => 'Laporan', 'admin.settings' => 'Pengaturan']; @endphp
<div class="min-h-screen md:grid md:grid-cols-[14rem_1fr]">
  <aside class="bg-spruce p-4 text-white md:min-h-screen">
    <p class="font-display text-2xl font-semibold">Lanskap Resort</p>
    <p class="mb-4 text-xs text-white/60">{{ auth()->user()->email }}</p>
    <nav class="flex gap-1 overflow-x-auto md:block md:space-y-1">
      @foreach($nav as $r => $label)<a href="{{ route($r) }}" class="block whitespace-nowrap rounded px-3 py-2 text-sm {{ request()->routeIs($r.'*') ? 'bg-mist/15 font-semibold' : 'hover:bg-mist/10' }}">{{ $label }}</a>@endforeach
      <a href="{{ route('home') }}" target="_blank" class="block whitespace-nowrap rounded px-3 py-2 text-sm hover:bg-mist/10">Lihat situs</a>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="w-full rounded px-3 py-2 text-left text-sm hover:bg-mist/10">Keluar</button></form>
    </nav>
  </aside>
  <main class="min-w-0 p-5 md:p-8">
    @if(session('ok'))<div class="mb-4 rounded bg-spruce-100 px-4 py-3 text-sm">{{ session('ok') }}</div>@endif
    @if(session('err'))<div class="mb-4 rounded bg-red-100 px-4 py-3 text-sm text-red-900">{{ session('err') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded bg-red-100 px-4 py-3 text-sm text-red-900">{{ $errors->first() }}</div>@endif
    @yield('content')
  </main>
</div>
@endsection
