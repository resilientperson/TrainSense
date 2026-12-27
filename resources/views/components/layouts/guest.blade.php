@props(['title' => 'TrainSense'])
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
<title>{{ $title }} · TrainSense</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="{{ asset('css/trainsense.css') }}" />
@stack('styles')
</head>
<body>
<header class="guest-nav">
  <div class="guest-nav-inner">
    <a class="logo" href="{{ route('landing') }}">
      <span class="logo-mark" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
      </span>
      TrainSense
    </a>
    <div class="guest-actions">
      @auth
        @if (auth()->user()->onboarding_completed)
          <a class="btn btn-primary" href="{{ route('dashboard') }}">
            Buka Dashboard
          </a>
        @endif
        <form method="POST" action="{{ route('logout') }}" style="display:inline">
          @csrf
          <button type="submit" class="btn btn-ghost">Keluar</button>
        </form>
      @else
        <a class="btn btn-ghost" href="{{ route('login') }}">Masuk</a>
        <a class="btn btn-primary" href="{{ route('register') }}">Daftar Gratis</a>
      @endauth
    </div>
  </div>
</header>

{{ $slot }}

<div class="toast" id="toast" role="status" aria-live="polite">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
  <span id="toastText"></span>
</div>
@if (session('toast'))
  <div id="flashToastMessage" data-message="{{ session('toast') }}" hidden></div>
@endif

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
