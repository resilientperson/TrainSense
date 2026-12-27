(() => {
  const form = document.getElementById('profileForm');
  if (!form) return;

  const $ = (s) => document.querySelector(s);
  const LOAD = parseFloat(form.dataset.load || '0');
  const MAX = 3000;
  const RANGES = { Pemula: [600, 1200], Menengah: [1200, 1800], Lanjut: [1800, 2600] };
  const fmt = (n) => n.toLocaleString('id-ID');

  const snapshot = () =>
    JSON.stringify(
      [...new FormData(form).entries()].concat(
        [...form.querySelectorAll('input[type=checkbox]')].map((c) => [c.name + ':' + c.value, c.checked])
      )
    );

  const captureState = () =>
    [...form.elements]
      .filter((el) => el.name && el.name !== '_token' && el.name !== '_method')
      .map((el) => ({ el, value: el.value, checked: el.checked }));

  let saved = snapshot();
  let savedState = captureState();

  function age(dob) {
    const d = new Date(dob);
    const now = new Date();
    if (isNaN(d.getTime())) return null;
    let a = now.getFullYear() - d.getFullYear();
    const m = now.getMonth() - d.getMonth();
    if (m < 0 || (m === 0 && now.getDate() < d.getDate())) a--;
    return a;
  }

  function initials(n) {
    return n.trim().split(/\s+/).slice(0, 2).map((w) => (w[0] ? w[0].toUpperCase() : '')).join('') || '?';
  }

  function render() {
    const f = new FormData(form);
    const name = (f.get('name') || '').trim() || '—';
    const level = f.get('level') || 'Menengah';
    const [lo, hi] = RANGES[level] || RANGES.Menengah;
    const a = age(f.get('dob'));
    const sex = f.get('sex') === 'P' ? 'Perempuan' : 'Laki-laki';
    const w = parseFloat(f.get('weight_kg'));
    const h = parseFloat(f.get('height_cm')) / 100;
    const sports = f.getAll('sports[]');
    const target = parseInt(f.get('weekly_target'), 10);

    $('#ageOut').textContent = a ?? '–';
    $('#sumName').textContent = name;
    $('#sumAvatar').textContent = initials(name);
    $('#sumMeta').textContent = (a != null ? a + ' tahun · ' : '') + sex;
    $('#sumLevel').textContent = level;
    $('#sumRhr').textContent = (f.get('rhr') || '–') + ' bpm';
    $('#sumTarget').textContent = (isNaN(target) ? '–' : target) + ' sesi';
    $('#sumSports').textContent = sports.length ? sports.join(', ') : 'Belum dipilih';

    const bmi = w > 0 && h > 0 ? w / (h * h) : NaN;
    const bb = $('#bmiBadge');
    $('#sumBmi').textContent = isNaN(bmi) ? '–' : bmi.toFixed(1);
    if (isNaN(bmi)) {
      bb.hidden = true;
    } else {
      bb.hidden = false;
      const [t, c] =
        bmi < 18.5 ? ['Kurang', 'warn'] : bmi < 25 ? ['Normal', 'safe'] : bmi < 30 ? ['Berlebih', 'warn'] : ['Obesitas', 'danger'];
      bb.textContent = t;
      bb.className = 'badge badge-' + c;
    }

    $('#band').style.left = (lo / MAX) * 100 + '%';
    $('#band').style.width = ((hi - lo) / MAX) * 100 + '%';
    const pin = $('#pin');
    if (pin) {
      pin.style.left = Math.min(100, (LOAD / MAX) * 100) + '%';
    }
    const cat = $('#loadCat');
    const note = $('#loadNote');
    if (LOAD < lo) {
      cat.textContent = 'Di bawah rentang';
      cat.className = 'badge badge-primary';
      note.textContent = `Untuk level ${level}, ${fmt(LOAD)} poin tergolong ringan. AI akan lebih sering menyarankan sesi Normal–Intensif.`;
    } else if (LOAD > hi) {
      cat.textContent = 'Di atas rentang';
      cat.className = 'badge badge-danger';
      note.textContent = `Untuk level ${level}, ${fmt(LOAD)} poin sudah melampaui rentang normal. Saran akan condong ke Istirahat atau Easy.`;
    } else {
      cat.textContent = 'Dalam rentang';
      cat.className = 'badge badge-safe';
      note.textContent = `Bebanmu berada di dalam rentang normal ${fmt(lo)}–${fmt(hi)} poin untuk level ${level}.`;
    }

    $('#sumNote').textContent =
      `Dengan level ${level}, beban ${fmt(lo)}–${fmt(hi)} poin per minggu dianggap normal. ` +
      (isNaN(target) ? '' : `Pertahankan ${target} sesi dengan minimal ${target >= 6 ? 1 : 2} hari pemulihan.`);

    $('#savebar').classList.toggle('show', snapshot() !== saved);
  }

  form.addEventListener('input', render);
  form.addEventListener('change', render);

  $('#discardBtn').addEventListener('click', () => {
    savedState.forEach(({ el, value, checked }) => {
      if (el.type === 'checkbox' || el.type === 'radio') {
        el.checked = checked;
      } else {
        el.value = value;
      }
    });
    render();
  });

  const dlg = $('#resetDialog');
  $('#resetBtn').addEventListener('click', () => {
    $('#confirmText').value = '';
    $('#rdConfirm').disabled = true;
    dlg.showModal();
    $('#confirmText').focus();
  });
  $('#confirmText').addEventListener('input', (e) => {
    $('#rdConfirm').disabled = e.target.value.trim() !== 'HAPUS';
  });
  $('#rdCancel').addEventListener('click', () => dlg.close());

  render();
})();
