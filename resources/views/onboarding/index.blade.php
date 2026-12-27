<x-layouts.guest title="Pengaturan Awal">
@php
    $selectedSports = old('sports', ['Lari', 'Gym']);
    $selectedLevel = old('level', 'Menengah');
    $selectedSex = old('sex', 'L');
    $selectedGoal = old('goal', 'Menjaga kebugaran');
    $goals = [
        'Meningkatkan daya tahan',
        'Persiapan lomba 10K',
        'Menambah kekuatan otot',
        'Menjaga kebugaran',
        'Menurunkan berat badan',
    ];
@endphp
<div class="onboarding-wrap reveal">
  <div style="margin-bottom:20px">
    <span class="eyebrow">Langkah Awal · Personalisasi</span>
    <h1 style="font-size:26px;margin-top:4px">Halo, {{ $user->name }}! Atur Profil Kebugaranmu</h1>
    <p class="muted" style="margin-top:4px">TrainSense akan menyesuaikan target beban mingguan dan saran latihan harian berdasarkan data tubuhmu.</p>
  </div>

  <form method="POST" action="{{ route('onboarding.store') }}" style="display:flex;flex-direction:column;gap:16px" novalidate>
    @csrf

    <section class="card">
      <div class="card-head" style="margin-bottom:16px">
        <div>
          <span class="eyebrow">1. Data Fisik</span>
          <h2 style="margin-top:2px">Informasi dasar tubuh</h2>
        </div>
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="dob">Tanggal Lahir</label>
          <input class="input mono @error('dob') is-invalid @enderror" id="dob" name="dob" type="date" value="{{ old('dob') }}" max="{{ now()->subDay()->toDateString() }}" required />
          @error('dob') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
          <span class="lbl" id="sex-lbl">Jenis Kelamin</span>
          <div class="seg" role="radiogroup" aria-labelledby="sex-lbl">
            <label><input type="radio" name="sex" value="L" {{ $selectedSex === 'L' ? 'checked' : '' }} /><span>Laki-laki</span></label>
            <label><input type="radio" name="sex" value="P" {{ $selectedSex === 'P' ? 'checked' : '' }} /><span>Perempuan</span></label>
          </div>
          @error('sex') <span class="error">{{ $message }}</span> @enderror
        </div>
      </div>
      <div class="grid-3" style="margin-top:14px">
        <div class="field">
          <label for="weight_kg">Berat Badan</label>
          <div class="input-unit">
            <input class="input @error('weight_kg') is-invalid @enderror" id="weight_kg" name="weight_kg" type="number" step="0.1" min="30" max="200" value="{{ old('weight_kg') }}" placeholder="Contoh: 65" required />
            <span>kg</span>
          </div>
          @error('weight_kg') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
          <label for="height_cm">Tinggi Badan</label>
          <div class="input-unit">
            <input class="input @error('height_cm') is-invalid @enderror" id="height_cm" name="height_cm" type="number" inputmode="decimal" step="0.1" min="120" max="230" value="{{ old('height_cm') }}" placeholder="Contoh: 170" required />
            <span>cm</span>
          </div>
          @error('height_cm') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
          <label for="rhr">Detak Istirahat <span class="hint">Opsional</span></label>
          <div class="input-unit">
            <input class="input @error('rhr') is-invalid @enderror" id="rhr" name="rhr" type="number" step="1" min="30" max="110" value="{{ old('rhr') }}" placeholder="Contoh: 65" />
            <span>bpm</span>
          </div>
          @error('rhr') <span class="error">{{ $message }}</span> @enderror
        </div>
      </div>
    </section>

    <section class="card">
      <div class="card-head" style="margin-bottom:16px">
        <div>
          <span class="eyebrow">2. Profil Olahraga</span>
          <h2 style="margin-top:2px">Level kebugaran &amp; target mingguan</h2>
        </div>
      </div>

      <div class="levels" role="radiogroup" aria-label="Level kebugaran">
        <label class="lvl">
          <input type="radio" name="level" value="Pemula" {{ $selectedLevel === 'Pemula' ? 'checked' : '' }} />
          <span><strong>Pemula</strong><small>Rutin &lt; 6 bulan, 1–3 sesi/minggu</small><em>600–1.200 poin</em></span>
        </label>
        <label class="lvl">
          <input type="radio" name="level" value="Menengah" {{ $selectedLevel === 'Menengah' ? 'checked' : '' }} />
          <span><strong>Menengah</strong><small>Rutin 6–24 bulan, 3–5 sesi/minggu</small><em>1.200–1.800 poin</em></span>
        </label>
        <label class="lvl">
          <input type="radio" name="level" value="Lanjut" {{ $selectedLevel === 'Lanjut' ? 'checked' : '' }} />
          <span><strong>Lanjut</strong><small>Rutin &gt; 2 tahun, 5+ sesi/minggu</small><em>1.800–2.600 poin</em></span>
        </label>
      </div>
      @error('level') <span class="error" style="margin-top:6px">{{ $message }}</span> @enderror

      <div class="field" style="margin-top:18px">
        <span class="lbl">Olahraga yang sering kamu lakukan</span>
        <div class="chips">
          @foreach ($sportTypes as $sport)
            <label class="chip">
              <input type="checkbox" name="sports[]" value="{{ $sport }}" {{ in_array($sport, $selectedSports, true) ? 'checked' : '' }} />
              <span>{{ $sport }}</span>
            </label>
          @endforeach
        </div>
        @error('sports') <span class="error">{{ $message }}</span> @enderror
      </div>

      <div class="grid-2" style="margin-top:16px">
        <div class="field">
          <label for="weekly_target">Target Sesi per Minggu</label>
          <div class="input-unit">
            <input class="input @error('weekly_target') is-invalid @enderror" id="weekly_target" name="weekly_target" type="number" min="1" max="14" value="{{ old('weekly_target', 4) }}" required />
            <span>sesi</span>
          </div>
          @error('weekly_target') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
          <label for="goal">Tujuan Utama</label>
          <select class="input" id="goal" name="goal">
            @foreach ($goals as $g)
              <option value="{{ $g }}" {{ $selectedGoal === $g ? 'selected' : '' }}>{{ $g }}</option>
            @endforeach
          </select>
          @error('goal') <span class="error">{{ $message }}</span> @enderror
        </div>
      </div>
    </section>

    <div style="display:flex;justify-content:flex-end">
      <button type="submit" class="btn btn-primary">Simpan &amp; Mulai Gunakan TrainSense</button>
    </div>
  </form>
</div>
</x-layouts.guest>
