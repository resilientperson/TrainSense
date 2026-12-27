(() => {
  const form = document.getElementById('logForm');
  if (!form) return;

  const RPE = [
    ['Sangat ringan', 'Hampir tanpa usaha, seperti jalan santai.'],
    ['Ringan', 'Bisa ngobrol dengan nyaman sepanjang sesi.'],
    ['Sedang', 'Napas mulai terasa, masih bisa bicara lancar.'],
    ['Agak berat', 'Berkeringat, bicara mulai terputus-putus.'],
    ['Berat', 'Butuh fokus untuk mempertahankan tempo.'],
    ['Berat+', 'Napas dalam, hanya bisa bicara kalimat pendek.'],
    ['Sangat berat', 'Napas berat, sulit bicara lebih dari beberapa kata.'],
    ['Sangat berat+', 'Hanya bisa bertahan dalam waktu singkat.'],
    ['Hampir maksimal', 'Di ambang batas, tidak bisa bicara.'],
    ['Maksimal', 'Usaha penuh, tidak mungkin lebih keras lagi.'],
  ];
  const SLEEP = [
    'Sangat buruk', 'Sangat buruk', 'Buruk', 'Buruk', 'Kurang',
    'Cukup', 'Cukup nyenyak', 'Nyenyak', 'Sangat nyenyak', 'Sempurna',
  ];
  const tone = (n) => (n <= 3 ? '#0F766E' : n <= 6 ? '#1E3A8A' : n <= 8 ? '#B45309' : '#991B1B');
  const fmt = (n) => n.toLocaleString('id-ID');
  const $ = (id) => document.getElementById(id);

  const scale = $('rpeScale');
  const initialRpe = parseInt(scale.dataset.initial || '7', 10);
  RPE.forEach(([name], i) => {
    const n = i + 1;
    scale.insertAdjacentHTML(
      'beforeend',
      `<label class="rpe-cell" style="--tone:${tone(n)}"><input type="radio" name="rpe" value="${n}" ${n === initialRpe ? 'checked' : ''} aria-label="RPE ${n}, ${name}"/><span><i style="height:${12 + n * 5}px"></i><b>${n}</b></span></label>`
    );
  });

  const BASE_7D = parseFloat(form.dataset.base7d || '0');
  const CHRONIC = Math.max(1, parseFloat(form.dataset.chronic || '1200'));
  const dur = $('duration_min');
  const sleep = $('sleep_quality');
  const notes = $('notes');

  function update() {
    const duration = parseInt(dur.value, 10);
    const rpeInput = form.querySelector('input[name="rpe"]:checked');
    const rpe = rpeInput ? parseInt(rpeInput.value, 10) : 7;
    const sleepVal = parseInt(sleep.value, 10);

    const validDur = Number.isInteger(duration) && duration >= 5 && duration <= 300;
    dur.setAttribute('aria-invalid', String(!validDur));
    $('durErr').textContent = validDur ? '' : 'Durasi harus 5–300 menit.';

    document.querySelectorAll('.rpe-cell').forEach((c, i) => c.classList.toggle('on', i < rpe));
    $('rpeNum').textContent = rpe;
    $('rpeNum').style.color = tone(rpe);
    $('rpeName').textContent = RPE[rpe - 1][0];
    $('rpeDesc').textContent = RPE[rpe - 1][1];
    $('sleepVal').textContent = sleepVal;
    $('sleepHint').textContent = SLEEP[sleepVal - 1];

    const d = validDur ? duration : 0;
    const load = d * rpe;
    const total = BASE_7D + load;
    const acwr = total / CHRONIC;

    $('pvLoad').textContent = fmt(load);
    $('pvFormula').textContent = `${d} mnt × intensitas ${rpe}`;
    $('pv7d').textContent = fmt(total);
    $('pv7dDelta').textContent = `+${fmt(load)}`;
    $('pvAcwr').textContent = acwr.toFixed(2);
    $('pvMarker').style.left = Math.min(100, Math.max(0, ((acwr - 0.4) / 1.8) * 100)) + '%';

    const badge = $('pvBadge');
    const note = $('pvNote');
    if (acwr <= 1.3) {
      badge.className = 'badge badge-safe';
      badge.textContent = 'Aman';
      note.className = 'note';
      note.textContent = 'Lonjakan beban masih dalam zona aman. Pertahankan pola latihan dan jaga kualitas tidur.';
    } else if (acwr <= 1.5) {
      badge.className = 'badge badge-warn';
      badge.textContent = 'Waspada';
      note.className = 'note warn';
      note.textContent = 'Beban mendekati batas. Kemungkinan besar AI akan menyarankan sesi Easy untuk besok.';
    } else {
      badge.className = 'badge badge-danger';
      badge.textContent = 'Bahaya';
      note.className = 'note danger';
      note.textContent = 'Lonjakan beban di atas 1.50 meningkatkan risiko cedera. Pertimbangkan durasi atau intensitas lebih ringan, atau jadwalkan istirahat besok.';
    }
    return validDur;
  }

  form.addEventListener('input', update);
  form.addEventListener('change', update);
  document.querySelectorAll('[data-step]').forEach((b) =>
    b.addEventListener('click', () => {
      const cur = parseInt(dur.value, 10) || 0;
      dur.value = Math.min(300, Math.max(5, cur + parseInt(b.dataset.step, 10)));
      update();
    })
  );
  document.querySelectorAll('[data-preset]').forEach((b) =>
    b.addEventListener('click', () => {
      dur.value = b.dataset.preset;
      update();
    })
  );
  notes.addEventListener('input', () => {
    $('noteCount').textContent = notes.value.length;
  });
  form.addEventListener('reset', () =>
    setTimeout(() => {
      $('noteCount').textContent = notes.value.length;
      update();
    })
  );

  update();
})();
