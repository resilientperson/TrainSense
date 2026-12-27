<x-layouts.app title="Pengaturan Profil">
@push('styles')
<style>
  .split { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
  .stack { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
  .card-head { display: flex; flex-direction: column; gap: 4px; margin-bottom: 20px; }
  .card-head p { color: var(--muted); font-size: 13px; text-wrap: pretty; }

  .range-viz { margin-top: 16px; padding: 16px; border-radius: 10px; background: #F8FAFC; border: 1px solid var(--border); display: flex; flex-direction: column; gap: 10px; }
  .range-viz .row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap; }
  .range-viz .row p { font-size: 13px; color: var(--muted); }
  .track { position: relative; height: 28px; }
  .track .base { position: absolute; left: 0; right: 0; top: 11px; height: 6px; border-radius: 99px; background: var(--border); }
  .track .band { position: absolute; top: 11px; height: 6px; border-radius: 99px; background: var(--primary); transition: left .35s ease, width .35s ease; }
  .track .pin { position: absolute; top: 0; width: 2px; height: 28px; background: var(--text); transform: translateX(-1px); }
  .track .pin::after { content: ""; position: absolute; top: 8px; left: -5px; width: 12px; height: 12px; border-radius: 50%; background: var(--card); border: 2px solid var(--text); }
  .ticks { display: flex; justify-content: space-between; font-size: 11px; color: var(--muted); }

  .toggle-list { list-style: none; display: flex; flex-direction: column; }
  .toggle-list li { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 14px 0; border-bottom: 1px solid var(--border); }
  .toggle-list li:first-child { padding-top: 0; }
  .toggle-list li:last-child { border-bottom: none; padding-bottom: 0; }
  .toggle-list strong { display: block; font-size: 14px; font-weight: 600; }
  .toggle-list p { font-size: 13px; color: var(--muted); }
  .switch { position: relative; width: 40px; height: 22px; flex-shrink: 0; }
  .switch input { position: absolute; inset: 0; opacity: 0; cursor: pointer; margin: 0; z-index: 1; }
  .switch i { position: absolute; inset: 0; border-radius: 99px; background: #CBD5E1; transition: background .2s; }
  .switch i::after { content: ""; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: var(--card); transition: transform .2s; box-shadow: 0 1px 2px rgba(15,23,42,.2); }
  .switch input:checked + i { background: var(--primary); }
  .switch input:checked + i::after { transform: translateX(18px); }
  .time-inline { display: flex; align-items: center; gap: 10px; }
  .time-inline .input { width: 110px; min-height: 36px; padding: 6px 10px; font-family: "IBM Plex Mono", monospace; }

  .fixed-rule { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px; border: 1px dashed var(--border); border-radius: 10px; }
  .fixed-rule p { font-size: 13px; color: var(--muted); }

  .data-actions { display: flex; flex-direction: column; }
  .data-actions > div { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 14px 0; border-bottom: 1px solid var(--border); flex-wrap: wrap; }
  .data-actions > div:first-child { padding-top: 0; }
  .data-actions > div:last-child { border-bottom: none; padding-bottom: 0; }
  .data-actions strong { display: block; font-weight: 600; }
  .data-actions p { font-size: 13px; color: var(--muted); }

  .summary { position: sticky; top: 24px; display: flex; flex-direction: column; gap: 20px; }
  .who { display: flex; align-items: center; gap: 14px; }
  .who .avatar { width: 52px; height: 52px; font-size: 17px; }
  .who strong { display: block; font-size: 16px; }
  .who span { font-size: 13px; color: var(--muted); }
  .stat-list { list-style: none; display: flex; flex-direction: column; border-top: 1px solid var(--border); }
  .stat-list li { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--border); }
  .stat-list li:last-child { border-bottom: none; padding-bottom: 0; }
  .stat-list .label { font-size: 13px; color: var(--muted); }
  .stat-list .value { font-weight: 600; text-align: right; }
  .note { font-size: 13px; line-height: 1.6; padding: 14px; border-radius: 10px; background: #F8FAFC; border: 1px solid var(--border); text-wrap: pretty; }

  .savebar { position: sticky; bottom: 16px; z-index: 20; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px 12px 20px; background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: 0 8px 24px rgba(15,23,42,.08); flex-wrap: wrap; transform: translateY(12px); opacity: 0; pointer-events: none; transition: opacity .2s, transform .2s; }
  .savebar.show { opacity: 1; transform: none; pointer-events: auto; }
  .savebar p { font-weight: 500; display: flex; align-items: center; gap: 8px; }
  .savebar p::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--warn); }
  .savebar .acts { display: flex; gap: 8px; }

  dialog { border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; max-width: 420px; width: calc(100% - 32px); margin: auto; color: var(--text); box-shadow: 0 16px 40px rgba(15,23,42,.16); }
  dialog::backdrop { background: rgba(15,23,42,.4); }
  dialog h2 { font-size: 18px; margin-bottom: 8px; }
  dialog p { color: var(--muted); margin-bottom: 16px; text-wrap: pretty; }
  dialog .acts { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }

  @media (max-width: 1080px) { .split { grid-template-columns: 1fr; } .summary { position: static; order: -1; } }
  @media (max-width: 600px) { .savebar .acts { width: 100%; } .savebar .acts .btn { flex: 1; } }
</style>
@endpush

@php
  /** @var \App\Models\User $user */
  $selectedSports = old('sports', $user->sports_json ?? ['Lari']);
  $selectedLevel = old('level', $user->level ?? 'Menengah');
  $selectedSex = old('sex', $user->sex ?? 'L');
  $selectedGoal = old('goal', $user->goal ?? 'Menjaga kebugaran');
  $goals = [
      'Meningkatkan daya tahan',
      'Persiapan lomba 10K',
      'Menambah kekuatan otot',
      'Menjaga kebugaran',
      'Menurunkan berat badan',
  ];
@endphp

<header class="top reveal">
  <div>
    <div class="crumb"><a href="{{ route('dashboard') }}">Dashboard AI</a><span aria-hidden="true">/</span><span>Pengaturan Profil</span></div>
    <h1>Pengaturan Profil</h1>
    <p>Data ini dipakai AI untuk menyesuaikan rentang beban dan saran latihanmu.</p>
  </div>
</header>

<form id="profileForm" class="split" method="POST" action="{{ route('profile.update') }}" data-load="{{ $acuteLoad7d }}" novalidate>
  @csrf
  @method('PUT')
  <div class="stack">
    <section class="card reveal" style="animation-delay:.04s" aria-labelledby="s-diri">
      <div class="card-head">
        <span class="eyebrow">Data Diri</span>
        <h2 id="s-diri">Informasi dasar</h2>
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="name">Nama lengkap</label>
          <input class="input @error('name') is-invalid @enderror" id="name" name="name" autocomplete="name" value="{{ old('name', $user->name) }}" maxlength="60" required />
          <span class="error" id="name-err" role="alert">@error('name'){{ $message }}@enderror</span>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $user->email) }}" required />
          <span class="error" id="email-err" role="alert">@error('email'){{ $message }}@enderror</span>
        </div>
        <div class="field" style="grid-column:1 / -1">
          <label for="current_password">Kata sandi saat ini <span class="hint">Wajib diisi hanya jika mengganti email</span></label>
          <input class="input @error('current_password') is-invalid @enderror" id="current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Kosongkan jika email tidak berubah" />
          <span class="error" role="alert">@error('current_password'){{ $message }}@enderror</span>
        </div>
        <div class="field">
          <label for="dob">Tanggal lahir</label>
          <input class="input mono @error('dob') is-invalid @enderror" id="dob" name="dob" type="date" value="{{ old('dob', $user->dob?->toDateString() ?? '1999-04-12') }}" max="{{ now()->subDay()->toDateString() }}" required />
          <span class="hint">Usia saat ini: <b class="mono" id="ageOut">{{ $user->age ?? '–' }}</b> tahun</span>
          @error('dob') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
          <span class="lbl" id="sex-lbl">Jenis kelamin</span>
          <div class="seg" role="radiogroup" aria-labelledby="sex-lbl">
            <label><input type="radio" name="sex" value="L" {{ $selectedSex === 'L' ? 'checked' : '' }} /><span>Laki-laki</span></label>
            <label><input type="radio" name="sex" value="P" {{ $selectedSex === 'P' ? 'checked' : '' }} /><span>Perempuan</span></label>
          </div>
        </div>
      </div>
      <div class="grid-3" style="margin-top:8px">
        <div class="field">
          <label for="weight_kg">Berat badan</label>
          <div class="input-unit"><input class="input @error('weight_kg') is-invalid @enderror" id="weight_kg" name="weight_kg" type="number" inputmode="decimal" min="30" max="200" step="0.1" value="{{ old('weight_kg', $user->weight_kg ?? 68) }}" /><span>kg</span></div>
          <span class="error" id="weight-err" role="alert">@error('weight_kg'){{ $message }}@enderror</span>
        </div>
        <div class="field">
          <label for="height_cm">Tinggi badan</label>
          <div class="input-unit"><input class="input @error('height_cm') is-invalid @enderror" id="height_cm" name="height_cm" type="number" inputmode="decimal" min="120" max="230" step="0.1" value="{{ old('height_cm', $user->height_cm ?? 172) }}" /><span>cm</span></div>
          <span class="error" id="height-err" role="alert">@error('height_cm'){{ $message }}@enderror</span>
        </div>
        <div class="field">
          <label for="rhr">Detak jantung istirahat <span class="hint">Opsional</span></label>
          <div class="input-unit"><input class="input @error('rhr') is-invalid @enderror" id="rhr" name="rhr" type="number" inputmode="numeric" min="30" max="110" step="1" value="{{ old('rhr', $user->rhr) }}" placeholder="Contoh: 62" /><span>bpm</span></div>
          <span class="error" id="rhr-err" role="alert">@error('rhr'){{ $message }}@enderror</span>
        </div>
      </div>
    </section>

    <section class="card reveal" style="animation-delay:.08s" aria-labelledby="s-level">
      <div class="card-head">
        <span class="eyebrow">Profil Olahraga</span>
        <h2 id="s-level">Level kebugaran &amp; olahraga utama</h2>
        <p>Level menentukan rentang beban mingguan normal tubuhmu. Coba ubah level untuk melihat posisi beban 7 harimu saat ini.</p>
      </div>

      <div class="levels" role="radiogroup" aria-label="Level kebugaran">
        <label class="lvl"><input type="radio" name="level" value="Pemula" {{ $selectedLevel === 'Pemula' ? 'checked' : '' }} /><span><strong>Pemula</strong><small>Rutin &lt; 6 bulan, 1–3 sesi/minggu</small><em>600–1.200 poin</em></span></label>
        <label class="lvl"><input type="radio" name="level" value="Menengah" {{ $selectedLevel === 'Menengah' ? 'checked' : '' }} /><span><strong>Menengah</strong><small>Rutin 6–24 bulan, 3–5 sesi/minggu</small><em>1.200–1.800 poin</em></span></label>
        <label class="lvl"><input type="radio" name="level" value="Lanjut" {{ $selectedLevel === 'Lanjut' ? 'checked' : '' }} /><span><strong>Lanjut</strong><small>Rutin &gt; 2 tahun, 5+ sesi/minggu</small><em>1.800–2.600 poin</em></span></label>
      </div>

      <div class="range-viz" aria-live="polite">
        <div class="row">
          <p>Beban 7 hari saat ini <b class="mono" style="color:var(--text)">{{ number_format($acuteLoad7d, 0, ',', '.') }} poin</b></p>
          <span class="badge badge-primary" id="loadCat">Menengah</span>
        </div>
        <div class="track" aria-hidden="true">
          <div class="base"></div>
          <div class="band" id="band"></div>
          <div class="pin" id="pin"></div>
        </div>
        <div class="ticks mono" aria-hidden="true"><span>0</span><span>750</span><span>1.500</span><span>2.250</span><span>3.000</span></div>
        <p class="hint" id="loadNote">—</p>
      </div>

      <div class="field" style="margin-top:20px">
        <span class="lbl" id="sport-lbl">Olahraga yang kamu lakukan</span>
        <div class="chips" role="group" aria-labelledby="sport-lbl">
          @foreach ($sportTypes as $sport)
            <label class="chip">
              <input type="checkbox" name="sports[]" value="{{ $sport }}" {{ in_array($sport, $selectedSports, true) ? 'checked' : '' }} />
              <span>{{ $sport }}</span>
            </label>
          @endforeach
        </div>
        <span class="error" id="sport-err" role="alert">@error('sports'){{ $message }}@enderror</span>
      </div>

      <div class="grid-2" style="margin-top:4px">
        <div class="field">
          <label for="weekly_target">Target sesi per minggu</label>
          <div class="input-unit"><input class="input @error('weekly_target') is-invalid @enderror" id="weekly_target" name="weekly_target" type="number" min="1" max="14" step="1" value="{{ old('weekly_target', $user->weekly_target ?? 4) }}" /><span>sesi</span></div>
          <span class="error" id="target-err" role="alert">@error('weekly_target'){{ $message }}@enderror</span>
        </div>
        <div class="field">
          <label for="goal">Tujuan utama</label>
          <select class="input" id="goal" name="goal">
            @foreach ($goals as $g)
              <option value="{{ $g }}" {{ $selectedGoal === $g ? 'selected' : '' }}>{{ $g }}</option>
            @endforeach
          </select>
        </div>
      </div>
    </section>

    <section class="card reveal" style="animation-delay:.12s" aria-labelledby="s-ai">
      <div class="card-head">
        <span class="eyebrow">Preferensi AI</span>
        <h2 id="s-ai">Perhitungan &amp; keamanan</h2>
      </div>
      <ul class="toggle-list">
        <li>
          <div><strong>Hitung tidur dalam kelelahan</strong><p>Kualitas tidur ikut memengaruhi input Tingkat Kelelahan.</p></div>
          <span class="switch"><input type="checkbox" name="sleep_factor" value="1" {{ old('sleep_factor', $prefs['sleep_factor'] ?? true) ? 'checked' : '' }} aria-label="Gunakan kualitas tidur dalam perhitungan kelelahan" /><i></i></span>
        </li>
      </ul>
      <div class="fixed-rule" style="margin-top:16px">
        <div><b>Peringatan keamanan &amp; lonjakan beban</b><p>Selalu aktif otomatis (batas aman rasio 0.80–1.30, tidur buruk 2 hari, latihan berat 3 hari).</p></div>
        <span class="badge badge-safe">Selalu Aktif</span>
      </div>
    </section>

    <section class="card reveal" style="animation-delay:.16s" aria-labelledby="s-data">
      <div class="card-head">
        <span class="eyebrow">Data &amp; Privasi</span>
        <h2 id="s-data">Kelola data latihan</h2>
      </div>
      <div class="data-actions">
        <div>
          <div>
            <strong>Ekspor riwayat latihan</strong>
            <p>
              @if ($totalSessions > 0)
                Unduh <span class="mono">{{ $totalSessions }}</span> sesi dalam format CSV.
              @else
                Belum ada sesi tercatat.
              @endif
            </p>
          </div>
          <a href="{{ route('profile.export') }}" class="btn btn-ghost">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>
            Unduh Data (CSV)
          </a>
        </div>
        <div>
          <div><strong>Atur ulang data latihan</strong><p>Menghapus semua sesi. Profil tetap tersimpan.</p></div>
          <button type="button" class="btn btn-danger" id="resetBtn">Atur Ulang Data</button>
        </div>
      </div>
    </section>

    <div class="savebar" id="savebar" role="region" aria-label="Perubahan belum disimpan">
      <p>Ada perubahan yang belum disimpan</p>
      <div class="acts">
        <button type="button" class="btn btn-ghost" id="discardBtn">Batalkan</button>
        <button type="submit" class="btn btn-primary" id="saveBtn">Simpan Perubahan</button>
      </div>
    </div>
  </div>

  <aside class="card summary reveal" style="animation-delay:.1s" aria-labelledby="sum-title">
    <h2 id="sum-title" class="eyebrow">Ringkasan Profil</h2>
    <div class="who">
      <span class="avatar" id="sumAvatar" aria-hidden="true">{{ $user->initials }}</span>
      <div><strong id="sumName">{{ $user->name }}</strong><span id="sumMeta">{{ $user->age ? $user->age . ' tahun · ' : '' }}{{ $selectedSex === 'P' ? 'Perempuan' : 'Laki-laki' }}</span></div>
    </div>
    <ul class="stat-list">
      <li><span class="label">Level</span><span class="value" id="sumLevel">{{ $selectedLevel }}</span></li>
      <li><span class="label">Indeks Massa Tubuh</span><span class="value"><span class="mono" id="sumBmi">{{ $user->bmi ? number_format($user->bmi, 1) : '–' }}</span> <span class="badge badge-safe" id="bmiBadge" style="margin-left:6px">Normal</span></span></li>
      <li><span class="label">Detak istirahat</span><span class="value mono" id="sumRhr">{{ $user->rhr ?? '–' }} bpm</span></li>
      <li><span class="label">Target mingguan</span><span class="value mono" id="sumTarget">{{ $user->weekly_target ?? 4 }} sesi</span></li>
      <li><span class="label">Olahraga</span><span class="value" id="sumSports" style="font-weight:500">{{ implode(', ', $selectedSports) }}</span></li>
    </ul>
    <div class="note" id="sumNote">—</div>
  </aside>
</form>

<div class="split" style="margin-top:16px">
  <div class="stack">
    <section class="card reveal" aria-labelledby="s-pass">
      <div class="card-head">
        <span class="eyebrow">Keamanan Akun</span>
        <h2 id="s-pass">Ganti kata sandi</h2>
      </div>
      <form method="POST" action="{{ route('profile.password') }}" style="display:flex;flex-direction:column;gap:14px" novalidate>
        @csrf
        @method('PUT')
        <div class="field">
          <label for="pw_current">Kata sandi saat ini</label>
          <input class="input @error('current_password', 'passwordUpdate') is-invalid @enderror" id="pw_current" name="current_password" type="password" autocomplete="current-password" required />
          @error('current_password', 'passwordUpdate') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="pw_new">Kata sandi baru</label>
            <input class="input @error('password', 'passwordUpdate') is-invalid @enderror" id="pw_new" name="password" type="password" autocomplete="new-password" required placeholder="Minimal 8 karakter" />
            @error('password', 'passwordUpdate') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div class="field">
            <label for="pw_confirm">Konfirmasi kata sandi baru</label>
            <input class="input" id="pw_confirm" name="password_confirmation" type="password" autocomplete="new-password" required />
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end">
          <button type="submit" class="btn btn-primary">Perbarui Kata Sandi</button>
        </div>
      </form>
    </section>

    <section class="card reveal" aria-labelledby="s-del-acc">
      <div class="card-head">
        <span class="eyebrow" style="color:var(--danger)">Zona Berbahaya</span>
        <h2 id="s-del-acc">Hapus akun permanen</h2>
        <p>Menghapus akun akan menghapus profil dan seluruh riwayat latihanmu secara permanen.</p>
      </div>
      <form method="POST" action="{{ route('profile.destroy') }}" style="display:flex;flex-direction:column;gap:14px" novalidate>
        @csrf
        @method('DELETE')
        <div class="grid-2">
          <div class="field">
            <label for="delete_password">Konfirmasi kata sandi</label>
            <input class="input @error('delete_password', 'accountDelete') is-invalid @enderror" id="delete_password" name="delete_password" type="password" autocomplete="current-password" required />
            @error('delete_password', 'accountDelete') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div class="field">
            <label for="confirm_delete">Ketik <b class="mono">HAPUS AKUN</b></label>
            <input class="input mono @error('confirm_delete', 'accountDelete') is-invalid @enderror" id="confirm_delete" name="confirm_delete" autocomplete="off" required placeholder="HAPUS AKUN" />
            @error('confirm_delete', 'accountDelete') <span class="error">{{ $message }}</span> @enderror
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end">
          <button type="submit" class="btn btn-danger">Hapus Akun Permanen</button>
        </div>
      </form>
    </section>
  </div>
</div>

<dialog id="resetDialog" aria-labelledby="rd-title">
  <h2 id="rd-title">Atur ulang data latihan?</h2>
  <p>Semua {{ $totalSessions }} sesi akan dihapus dan skor kesiapan dihitung ulang dari nol. Tindakan ini tidak dapat dibatalkan.</p>
  <form method="POST" action="{{ route('profile.reset') }}">
    @csrf
    @method('DELETE')
    <div class="field">
      <label for="confirmText">Ketik <b class="mono">HAPUS</b> untuk konfirmasi</label>
      <input class="input mono" id="confirmText" name="confirm_text" autocomplete="off" />
    </div>
    <div class="acts">
      <button type="button" class="btn btn-ghost" id="rdCancel">Batal</button>
      <button type="submit" class="btn btn-danger-solid" id="rdConfirm" disabled>Hapus Semua</button>
    </div>
  </form>
</dialog>

@push('scripts')
<script src="{{ asset('js/profile-form.js') }}"></script>
@endpush
</x-layouts.app>
