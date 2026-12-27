<x-layouts.guest title="Daftar Akun">
<div class="auth-wrap reveal">
  <div class="card" style="display:flex;flex-direction:column;gap:18px">
    <div>
      <span class="eyebrow">Mulai Gratis</span>
      <h1 style="font-size:22px;margin-top:4px">Buat Akun TrainSense</h1>
      <p class="muted" style="margin-top:4px">Setelah mendaftar, kamu akan mengatur level kebugaran awal dalam 1 menit.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" style="display:flex;flex-direction:column;gap:14px" novalidate>
      @csrf
      <div class="field">
        <label for="name">Nama Lengkap</label>
        <input class="input @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus placeholder="Contoh: Raka Pratama" />
        @error('name') <span class="error">{{ $message }}</span> @enderror
      </div>

      <div class="field">
        <label for="email">Email</label>
        <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required placeholder="nama@email.com" />
        @error('email') <span class="error">{{ $message }}</span> @enderror
      </div>

      <div class="field">
        <label for="password">Kata Sandi <span class="hint">Minimal 8 karakter</span></label>
        <input class="input @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" required placeholder="Minimal 8 karakter" />
        @error('password') <span class="error">{{ $message }}</span> @enderror
      </div>

      <div class="field">
        <label for="password_confirmation">Konfirmasi Kata Sandi</label>
        <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Ulangi kata sandi" />
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%">Daftar &amp; Lanjut Pengaturan Awal</button>
    </form>

    @if (config('app.demo_login_enabled'))
      <div class="divider">atau</div>

      <form method="POST" action="{{ route('login.demo') }}">
        @csrf
        <button type="submit" class="btn btn-ghost" style="width:100%">
          Masuk Cepat · Akun Demo (Raka Pratama)
        </button>
      </form>
    @endif

    <p class="muted" style="text-align:center;font-size:13px">
      Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--primary);font-weight:600;text-decoration:none">Masuk di sini</a>
    </p>
  </div>
</div>
</x-layouts.guest>
