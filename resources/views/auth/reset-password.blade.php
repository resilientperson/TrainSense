<x-layouts.guest title="Atur Ulang Kata Sandi">
<div class="auth-wrap reveal">
  <div class="card" style="display:flex;flex-direction:column;gap:18px">
    <div>
      <span class="eyebrow">Pemulihan Akun</span>
      <h1 style="font-size:22px;margin-top:4px">Buat Kata Sandi Baru</h1>
      <p class="muted" style="margin-top:4px">Masukkan kata sandi baru minimal 8 karakter.</p>
    </div>

    @if ($errors->any())
      <div class="alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" style="display:flex;flex-direction:column;gap:14px" novalidate>
      @csrf
      <input type="hidden" name="token" value="{{ $token }}" />

      <div class="field">
        <label for="email">Email</label>
        <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $email) }}" required />
        @error('email') <span class="error">{{ $message }}</span> @enderror
      </div>

      <div class="field">
        <label for="password">Kata Sandi Baru</label>
        <input class="input @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" required placeholder="Minimal 8 karakter" />
        @error('password') <span class="error">{{ $message }}</span> @enderror
      </div>

      <div class="field">
        <label for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
        <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Ulangi kata sandi baru" />
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%">Simpan Kata Sandi Baru</button>
    </form>
  </div>
</div>
</x-layouts.guest>
