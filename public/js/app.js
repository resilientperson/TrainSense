(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  if (sidebar && toggle) {
    toggle.addEventListener('click', () => {
      const open = sidebar.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });
  }

  let toastTimer = null;
  window.showToast = (message) => {
    const toast = document.getElementById('toast');
    const text = document.getElementById('toastText');
    if (!toast || !text) return;
    text.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  };

  const flashToast = document.getElementById('flashToastMessage');
  if (flashToast && flashToast.dataset.message) {
    window.showToast(flashToast.dataset.message);
  }

  // Interactive Info Tooltips (?)
  const closeAllTips = (except = null) => {
    document.querySelectorAll('.info-tip-btn').forEach((b) => {
      if (b === except) return;
      b.setAttribute('aria-expanded', 'false');
      const pop = document.getElementById(b.getAttribute('aria-controls'));
      if (pop) pop.hidden = true;
    });
  };

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.info-tip-btn');
    if (btn) {
      const pop = document.getElementById(btn.getAttribute('aria-controls'));
      if (!pop) return;
      const willOpen = pop.hidden;
      closeAllTips(btn);
      pop.hidden = !willOpen;
      btn.setAttribute('aria-expanded', String(willOpen));
      return;
    }
    if (!e.target.closest('.info-tip')) {
      closeAllTips();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAllTips();
  });
})();
