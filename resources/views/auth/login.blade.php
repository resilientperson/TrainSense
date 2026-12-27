<x-layouts.guest title="Masuk">
<div class="auth-wrap reveal">
  <div class="card" style="display:flex;flex-direction:column;gap:18px">
    <div>
      <span class="eyebrow">Selamat Datang Kembali</span>
      <h1 style="font-size:22px;margin-top:4px">Masuk ke TrainSense</h1>
      <p class="muted" style="margin-top:4px">Pantau beban latihan dan skor kesiapan tubuhmu hari ini.</p>
    </div>

    @if ($errors->any())
      <div class="alert-error" role="alert">
        {{ $errors->first() }}
      </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" style="display:flex;flex-direction:column;gap:14px" novalidate>
      @csrf
      <div class="field">
        <label for="email">Email</label>
        <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="nama@email.com" />
        @error('email') <span class="error">{{ $message }}</span> @enderror
      </div>

      <div class="field">
        <label for="password">
          <span>Kata Sandi</span>
          <a href="{{ route('password.request') }}" style="font-size:12px;font-weight:500;color:var(--primary);text-decoration:none">Lupa kata sandi?</a>
        </label>
        <input class="input @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi" />
        @error('password') <span class="error">{{ $message }}</span> @enderror
      </div>

      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);cursor:pointer">
        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} />
        Ingat saya di perangkat ini
      </label>

      <button type="submit" class="btn btn-primary" style="width:100%">Masuk</button>
    </form>

    @if (config('app.demo_login_enabled'))
      <div class="divider">atau coba langsung</div>

      <form method="POST" action="{{ route('login.demo') }}">
        @csrf
        <button type="submit" class="btn btn-ghost" style="width:100%">
          Masuk Cepat · Akun Demo (Raka Pratama)
        </button>
      </form>
    @endif

    <p class="muted" style="text-align:center;font-size:13px">
      Belum punya akun? <a href="{{ route('register') }}" style="color:var(--primary);font-weight:600;text-decoration:none">Daftar sekarang</a>
    </p>
  </div>
</div>
</x-layouts.guest>
