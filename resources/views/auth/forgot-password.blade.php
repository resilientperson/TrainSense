<x-layouts.guest title="Lupa Kata Sandi">
<div class="auth-wrap reveal">
  <div class="card" style="display:flex;flex-direction:column;gap:18px">
    <div>
      <span class="eyebrow">Pemulihan Akun</span>
      <h1 style="font-size:22px;margin-top:4px">Lupa Kata Sandi</h1>
      <p class="muted" style="margin-top:4px">Masukkan email akunmu. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>
    </div>

    @if (session('status'))
      <div class="alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
      <div class="alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" style="display:flex;flex-direction:column;gap:14px" novalidate>
      @csrf
      <div class="field">
        <label for="email">Email</label>
        <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="nama@email.com" />
        @error('email') <span class="error">{{ $message }}</span> @enderror
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Kirim Tautan Atur Ulang</button>
    </form>

    <p class="muted" style="text-align:center;font-size:13px">
      Ingat kata sandimu? <a href="{{ route('login') }}" style="color:var(--primary);font-weight:600;text-decoration:none">Kembali ke halaman masuk</a>
    </p>
  </div>
</div>
</x-layouts.guest>
