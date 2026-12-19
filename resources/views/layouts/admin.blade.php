@extends('layouts.base')
@section('title', 'Admin · Lanskap Resort')
@section('body')
@php
  $nav = [
    'admin.dashboard' => [
      'label' => 'Dashboard',
      'short' => 'Home',
      'icon' => '<path d="M4 5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5Zm10 0a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2V5Zm0 9a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2v-5Z"/>',
    ],
    'admin.units' => [
      'label' => 'Unit & siteplan',
      'short' => 'Unit',
      'icon' => '<path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z"/><path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z"/>',
    ],
    'admin.types' => [
      'label' => 'Tipe & harga',
      'short' => 'Tipe',
      'icon' => '<path fill-rule="evenodd" d="M5.25 2.25a3 3 0 0 0-3 3v4.318a3 3 0 0 0 .879 2.121l9.58 9.581c.92.92 2.39 1.186 3.548.428a18.849 18.849 0 0 0 5.441-5.44c.758-1.16.492-2.629-.428-3.548l-9.58-9.581a3 3 0 0 0-2.122-.879H5.25ZM6.375 7.5a1.125 1.125 0 1 0 0-2.25 1.125 1.125 0 0 0 0 2.25Z" clip-rule="evenodd"/>',
    ],
    'admin.bookings' => [
      'label' => 'Transaksi',
      'short' => 'Booking',
      'icon' => '<path fill-rule="evenodd" d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V3.375c0-1.036-.84-1.875-1.875-1.875H5.625ZM7.5 6.75a.75.75 0 0 0 0 1.5h9a.75.75 0 0 0 0-1.5h-9Zm0 3.75a.75.75 0 0 0 0 1.5h9a.75.75 0 0 0 0-1.5h-9Zm0 3.75a.75.75 0 0 0 0 1.5H12a.75.75 0 0 0 0-1.5H7.5Z" clip-rule="evenodd"/>',
    ],
    'admin.report' => [
      'label' => 'Laporan',
      'short' => 'Kas',
      'icon' => '<path d="M2.273 5.625A4.483 4.483 0 0 1 5.25 4.5h13.5c1.141 0 2.183.425 2.977 1.125A3 3 0 0 0 18.75 3H5.25a3 3 0 0 0-2.977 2.625ZM2.273 8.625A4.483 4.483 0 0 1 5.25 7.5h13.5c1.141 0 2.183.425 2.977 1.125A3 3 0 0 0 18.75 6H5.25a3 3 0 0 0-2.977 2.625ZM5.25 9a3 3 0 0 0-3 3v6a3 3 0 0 0 3 3h13.5a3 3 0 0 0 3-3v-6a3 3 0 0 0-3-3H15a.75.75 0 0 0-.75.75 2.25 2.25 0 0 1-4.5 0A.75.75 0 0 0 9 9H5.25Z"/>',
    ],
    'admin.settings' => [
      'label' => 'Pengaturan',
      'short' => 'Setelan',
      'icon' => '<path fill-rule="evenodd" d="M11.078 2.25c-.917 0-1.699.663-1.85 1.567L9.05 4.889c-.02.12-.115.26-.297.348a7.493 7.493 0 0 0-.986.57c-.166.115-.334.126-.45.083L6.3 5.508a1.875 1.875 0 0 0-2.282.819l-.922 1.597a1.875 1.875 0 0 0 .432 2.385l.84.692c.095.078.17.229.154.43a7.598 7.598 0 0 0 0 1.139c.015.2-.059.352-.153.43l-.841.692a1.875 1.875 0 0 0-.432 2.385l.922 1.597a1.875 1.875 0 0 0 2.282.818l1.019-.382c.115-.043.283-.031.45.082.312.214.641.405.985.57.182.088.277.228.297.35l.178 1.071c.151.904.933 1.567 1.85 1.567h1.844c.916 0 1.699-.663 1.85-1.567l.178-1.072c.02-.12.114-.26.297-.349.344-.165.673-.356.985-.57.167-.114.335-.125.45-.082l1.02.382a1.875 1.875 0 0 0 2.28-.819l.923-1.597a1.875 1.875 0 0 0-.432-2.385l-.84-.692c-.095-.078-.17-.229-.154-.43a7.614 7.614 0 0 0 0-1.139c-.016-.2.059-.352.153-.43l.84-.692c.708-.582.891-1.59.433-2.385l-.922-1.597a1.875 1.875 0 0 0-2.282-.818l-1.02.382c-.114.043-.282.031-.449-.083a7.49 7.49 0 0 0-.985-.57c-.183-.087-.277-.227-.297-.348l-.179-1.072a1.875 1.875 0 0 0-1.85-1.567h-1.843ZM12 15.75a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5Z" clip-rule="evenodd"/>',
    ],
  ];

  $leftMobile = ['admin.dashboard', 'admin.units', 'admin.types'];
  $centerMobile = 'admin.bookings';
  $rightMobile = ['admin.report', 'admin.settings'];
@endphp

<div class="min-h-screen md:grid md:grid-cols-[15.5rem_1fr]">
  {{-- Header khusus HP --}}
  <header class="sticky top-0 z-30 flex items-center justify-between border-b border-spruce/10 bg-white px-4 py-3 md:hidden">
    <div class="flex min-w-0 items-center gap-3">
      <div class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-spruce text-xs font-bold tracking-tight text-white shadow-sm shadow-spruce/30">
        LR
      </div>
      <div class="min-w-0">
        <p class="truncate font-display text-base font-semibold leading-tight text-ink">Lanskap Resort</p>
        <p class="truncate text-[11px] text-ink/55">{{ auth()->user()->email }}</p>
      </div>
    </div>
    <a href="{{ route('home') }}" target="_blank" title="Lihat situs" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-mist text-ink/70 transition hover:bg-spruce/10 hover:text-spruce">
      <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
        <path d="M15 3a.75.75 0 0 1 .75-.75h5.25a.75.75 0 0 1 .75.75v5.25a.75.75 0 0 1-1.5 0V4.81l-8.97 8.97a.75.75 0 1 1-1.06-1.06l8.97-8.97h-3.44A.75.75 0 0 1 15 3Z"/>
        <path d="M5.25 6.75A2.25 2.25 0 0 0 3 9v9.75A2.25 2.25 0 0 0 5.25 21H15a2.25 2.25 0 0 0 2.25-2.25v-5.25a.75.75 0 0 0-1.5 0v5.25a.75.75 0 0 1-.75.75H5.25a.75.75 0 0 1-.75-.75V9a.75.75 0 0 1 .75-.75h5.25a.75.75 0 0 0 0-1.5H5.25Z"/>
      </svg>
    </a>
  </header>

  {{-- Sidebar Desktop --}}
  <aside class="hidden border-r border-spruce/10 bg-white px-4 py-6 md:sticky md:top-0 md:flex md:h-screen md:flex-col">
    <div class="mb-8 flex items-center gap-3 px-2">
      <div class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-spruce text-sm font-bold tracking-tight text-white shadow-md shadow-spruce/25">
        LR
      </div>
      <div class="min-w-0">
        <p class="truncate font-display text-lg font-semibold leading-tight text-ink">Lanskap Resort</p>
        <p class="truncate text-xs text-ink/50">Panel Admin</p>
      </div>
    </div>

    <nav class="flex-1 space-y-1.5 overflow-y-auto">
      @foreach($nav as $r => $item)
        @php $active = request()->routeIs($r.'*'); @endphp
        <a href="{{ route($r) }}" class="flex items-center gap-3.5 rounded-2xl px-3.5 py-3 text-sm font-medium transition {{ $active ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink/65 hover:bg-mist hover:text-ink' }}">
          <svg class="h-5 w-5 shrink-0 {{ $active ? 'text-spruce' : 'text-ink/50' }}" fill="currentColor" viewBox="0 0 24 24">
            {!! $item['icon'] !!}
          </svg>
          <span class="truncate">{{ $item['label'] }}</span>
        </a>
      @endforeach
    </nav>

    <div class="mt-4 space-y-1 border-t border-spruce/10 pt-4">
      <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3.5 rounded-2xl px-3.5 py-2.5 text-sm font-medium text-ink/65 transition hover:bg-mist hover:text-ink">
        <svg class="h-5 w-5 shrink-0 text-ink/50" fill="currentColor" viewBox="0 0 24 24">
          <path d="M15 3a.75.75 0 0 1 .75-.75h5.25a.75.75 0 0 1 .75.75v5.25a.75.75 0 0 1-1.5 0V4.81l-8.97 8.97a.75.75 0 1 1-1.06-1.06l8.97-8.97h-3.44A.75.75 0 0 1 15 3Z"/>
          <path d="M5.25 6.75A2.25 2.25 0 0 0 3 9v9.75A2.25 2.25 0 0 0 5.25 21H15a2.25 2.25 0 0 0 2.25-2.25v-5.25a.75.75 0 0 0-1.5 0v5.25a.75.75 0 0 1-.75.75H5.25a.75.75 0 0 1-.75-.75V9a.75.75 0 0 1 .75-.75h5.25a.75.75 0 0 0 0-1.5H5.25Z"/>
        </svg>
        <span>Lihat situs</span>
      </a>
      <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="flex w-full items-center gap-3.5 rounded-2xl px-3.5 py-2.5 text-left text-sm font-medium text-ink/65 transition hover:bg-red-50 hover:text-red-600">
          <svg class="h-5 w-5 shrink-0 text-ink/50" fill="currentColor" viewBox="0 0 24 24">
            <path fill-rule="evenodd" d="M7.5 3.75A1.5 1.5 0 0 0 6 5.25v13.5a1.5 1.5 0 0 0 1.5 1.5h6a1.5 1.5 0 0 0 1.5-1.5V15a.75.75 0 0 1 1.5 0v3.75a3 3 0 0 1-3 3h-6a3 3 0 0 1-3-3V5.25a3 3 0 0 1 3-3h6a3 3 0 0 1 3 3V9A.75.75 0 0 1 15 9V5.25a1.5 1.5 0 0 0-1.5-1.5h-6Zm10.72 4.72a.75.75 0 0 1 1.06 0l3 3a.75.75 0 0 1 0 1.06l-3 3a.75.75 0 1 1-1.06-1.06l1.72-1.72H9a.75.75 0 0 1 0-1.5h10.94l-1.72-1.72a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/>
          </svg>
          <span>Keluar</span>
        </button>
      </form>
    </div>
  </aside>

  {{-- Konten Utama (pb-28 di HP supaya tidak ketutup bottom nav & tombol tengah) --}}
  <main class="min-w-0 p-5 pb-28 md:p-8 md:pb-8">
    @if(session('ok'))<div class="mb-4 rounded-xl bg-spruce-100 px-4 py-3 text-sm text-spruce">{{ session('ok') }}</div>@endif
    @if(session('err'))<div class="mb-4 rounded-xl bg-red-100 px-4 py-3 text-sm text-red-900">{{ session('err') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded-xl bg-red-100 px-4 py-3 text-sm text-red-900">{{ $errors->first() }}</div>@endif
    @yield('content')
  </main>

  {{-- Bottom Navigation khusus HP (dengan Floating Center Button) --}}
  <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-spruce/10 bg-white shadow-[0_-6px_25px_rgba(0,0,0,0.06)] md:hidden">
    <div class="relative grid grid-cols-7 items-center px-1 pb-2 pt-1.5">
      {{-- 3 Item Kiri --}}
      @foreach($leftMobile as $r)
        @php $item = $nav[$r]; $active = request()->routeIs($r.'*'); @endphp
        <a href="{{ route($r) }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-medium transition {{ $active ? 'font-semibold text-spruce' : 'text-ink/45 hover:text-ink/75' }}">
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            {!! $item['icon'] !!}
          </svg>
          <span class="truncate">{{ $item['short'] }}</span>
        </a>
      @endforeach

      {{-- Tombol Tengah Bulat Menonjol (Transaksi / Booking) --}}
      @php
        $centerItem = $nav[$centerMobile];
        $centerActive = request()->routeIs($centerMobile.'*');
      @endphp
      <div class="relative flex flex-col items-center justify-center">
        <a href="{{ route($centerMobile) }}" title="{{ $centerItem['label'] }}"
           class="absolute -top-8 grid h-14 w-14 place-items-center rounded-full border-4 border-white bg-spruce text-white shadow-[0_8px_20px_rgba(0,0,0,0.2)] transition active:scale-95 {{ $centerActive ? 'ring-2 ring-spruce/30' : '' }}">
          <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
            {!! $centerItem['icon'] !!}
          </svg>
        </a>
      </div>

      {{-- 2 Item Kanan --}}
      @foreach($rightMobile as $r)
        @php $item = $nav[$r]; $active = request()->routeIs($r.'*'); @endphp
        <a href="{{ route($r) }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-medium transition {{ $active ? 'font-semibold text-spruce' : 'text-ink/45 hover:text-ink/75' }}">
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            {!! $item['icon'] !!}
          </svg>
          <span class="truncate">{{ $item['short'] }}</span>
        </a>
      @endforeach

      {{-- Tombol Keluar (Merah) --}}
      <form method="post" action="{{ route('logout') }}" class="flex justify-center">
        @csrf
        <button type="submit" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-medium text-red-500 transition hover:text-red-600">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
          </svg>
          <span>Keluar</span>
        </button>
      </form>
    </div>
  </nav>
</div>
@endsection