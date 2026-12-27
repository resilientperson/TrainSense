<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="theme-color" content="#1E3A8A" />
<title>@yield('code') · @yield('title') — TrainSense</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any" />
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
<style>
  :root {
    --bg: #F1F5F9; --card: #FFFFFF; --border: #E2E8F0;
    --primary: #1E3A8A; --text: #0F172A; --muted: #526077;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: "IBM Plex Sans", system-ui, -apple-system, sans-serif;
    background: var(--bg); color: var(--text);
    min-height: 100vh; display: grid; place-items: center; padding: 24px;
    font-size: 14px; line-height: 1.6;
  }
  .err-card {
    max-width: 460px; width: 100%; background: var(--card);
    border: 1px solid var(--border); border-radius: 12px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    padding: 32px; text-align: center;
    display: flex; flex-direction: column; align-items: center; gap: 14px;
  }
  .logo-mark {
    width: 40px; height: 40px; border-radius: 10px; background: var(--primary);
    display: grid; place-items: center; color: #FFFFFF;
  }
  .code {
    font-family: "IBM Plex Mono", ui-monospace, monospace;
    font-size: 40px; font-weight: 600; line-height: 1; color: var(--primary);
    letter-spacing: -0.03em;
  }
  h1 { font-size: 20px; font-weight: 700; letter-spacing: -0.01em; }
  p { color: var(--muted); text-wrap: pretty; }
  .acts { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; margin-top: 8px; }
  .btn {
    font: inherit; font-weight: 600; padding: 10px 18px; border-radius: 8px;
    text-decoration: none; cursor: pointer; border: 1px solid transparent;
    display: inline-flex; align-items: center; justify-content: center;
  }
  .btn-primary { background: var(--primary); color: #FFFFFF; }
  .btn-primary:hover { background: #172E6E; }
  .btn-ghost { background: var(--card); color: var(--text); border-color: var(--border); }
  .btn-ghost:hover { background: var(--bg); }
</style>
</head>
<body>
<main class="err-card">
  <x-brand-logo :size="42" :withText="false" />
  <div class="code">@yield('code')</div>
  <h1>@yield('title')</h1>
  <p>@yield('message')</p>
  <div class="acts">
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke Beranda</a>
    @yield('secondary_action')
  </div>
</main>
</body>
</html>
