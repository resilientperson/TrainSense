@props(['title' => 'TrainSense'])
@php
    $user = auth()->user();
    $pageTitle = str_starts_with($title, 'TrainSense')
        ? $title
        : $title . ' — TrainSense';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
<meta name="theme-color" content="#1E3A8A" />
<meta name="description" content="TrainSense — Asisten Pelatih Pribadi berbasis AI untuk pelacakan latihan multi-olahraga, pemantauan risiko cedera (ACWR), dan rekomendasi beban adaptif." />
<title>{{ $pageTitle }}</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any" />
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="{{ asset('css/trainsense.css') }}?v=3" />
@stack('styles')
</head>
<body>
<x-page-loader />
<div class="app">
  <header class="mobile-header">
    <a class="logo" href="{{ route('dashboard') }}">
      <x-brand-logo :size="30" />
    </a>
    <button class="menu-toggle" id="menuToggle" type="button" aria-expanded="false" aria-controls="sidebar" aria-label="Buka menu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
  </header>
  <div class="drawer-backdrop" id="drawerBackdrop" aria-hidden="true"></div>
  <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-head">
      <a class="logo" href="{{ route('dashboard') }}">
        <x-brand-logo :size="32" />
      </a>
      <button class="drawer-close" id="drawerClose" type="button" aria-label="Tutup menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <nav class="nav" id="sidebar-nav">
      <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
        Dashboard AI
      </a>
      <a href="{{ route('workouts.create') }}" @if(request()->routeIs('workouts.*')) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        Catat Latihan
      </a>
      <a href="{{ route('fuzzy.index') }}" @if(request()->routeIs('fuzzy.*')) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20h18M6 16l4-6 4 3 5-8"/></svg>
        Analisis &amp; Simulasi
      </a>
      <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
        Pengaturan Profil
      </a>
    </nav>
    <div class="sidebar-foot">
      <div class="user-card">
        <span class="avatar sideAvatar" aria-hidden="true">{{ $user->initials }}</span>
        <div>
          <strong class="sideName">{{ $user->name }}</strong>
          <span class="sideLevel">Level: {{ $user->level }}</span>
        </div>
      </div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="logout-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Keluar
        </button>
      </form>
    </div>
  </aside>

  <main>
    {{ $slot }}
  </main>
</div>

<div class="toast" id="toast" role="status" aria-live="polite">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
  <span id="toastText"></span>
</div>
@if (session('toast'))
  <div id="flashToastMessage" data-message="{{ session('toast') }}" hidden></div>
@endif

<script src="{{ asset('js/app.js') }}?v=2"></script>
@stack('scripts')
</body>
</html>
