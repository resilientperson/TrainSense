(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  const backdrop = document.getElementById('drawerBackdrop');
  const closeBtn = document.getElementById('drawerClose');

  const setDrawerOpen = (open) => {
    if (!sidebar) return;
    sidebar.classList.toggle('open', open);
    if (backdrop) backdrop.classList.toggle('open', open);
    if (toggle) {
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    }
    document.body.style.overflow = open ? 'hidden' : '';
  };

  if (sidebar && toggle) {
    toggle.addEventListener('click', () => setDrawerOpen(!sidebar.classList.contains('open')));
    if (backdrop) backdrop.addEventListener('click', () => setDrawerOpen(false));
    if (closeBtn) closeBtn.addEventListener('click', () => setDrawerOpen(false));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) setDrawerOpen(false);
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

  // Page Loading Animation (Top Progress Bar + Branded Transition)
  const loader = document.getElementById('pageLoader');
  const progress = document.getElementById('topProgress');
  let loaderFailsafe = null;

  const hidePageLoader = () => {
    clearTimeout(loaderFailsafe);
    if (progress) {
      progress.classList.remove('is-loading');
      progress.classList.add('is-done');
      setTimeout(() => progress.classList.remove('is-done'), 320);
    }
    if (loader) {
      loader.classList.add('is-hidden');
      loader.classList.remove('is-active');
    }
  };

  const showPageLoader = () => {
    if (progress) {
      progress.classList.remove('is-done');
      progress.classList.add('is-loading');
    }
    if (loader) {
      loader.classList.remove('is-hidden');
      loader.classList.add('is-active');
    }
    clearTimeout(loaderFailsafe);
    loaderFailsafe = setTimeout(hidePageLoader, 3500);
  };

  // Dismiss initial entry overlay quickly once DOM is painted
  requestAnimationFrame(() => {
    setTimeout(hidePageLoader, 160);
  });
  window.addEventListener('pageshow', hidePageLoader);

  // Trigger on internal link clicks
  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href]');
    if (!link) return;
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    const href = link.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return;
    if (link.hasAttribute('download') || link.target === '_blank' || href.includes('/export')) return;
    try {
      const targetUrl = new URL(link.href, window.location.href);
      if (targetUrl.origin !== window.location.origin) return;
      if (targetUrl.href === window.location.href) return;
    } catch (_) {
      return;
    }
    showPageLoader();
  });

  // Trigger on standard form submissions
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
    if (form.target === '_blank' || form.dataset.noLoader === 'true') return;
    showPageLoader();
  });
})();
