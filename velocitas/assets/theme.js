(() => {
  const body = document.body;

  // Kop: wit zodra je voorbij de bovenkant van de banner bent
  const onScroll = () => body.classList.toggle('scrolled', scrollY > 40);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Menu
  const burger = document.querySelector('.burger');
  const setMenu = (open) => {
    body.classList.toggle('menu-open', open);
    burger.setAttribute('aria-expanded', open);
  };
  burger.addEventListener('click', () => setMenu(!body.classList.contains('menu-open')));
  matchMedia('(min-width:1081px)').addEventListener('change', () => setMenu(false));

  const nav = document.getElementById('nav');
  nav.querySelectorAll('li').forEach((li) => {
    const sub = li.querySelector(':scope > .sub-menu');
    if (!sub) return;
    const link = li.querySelector(':scope > a');
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'open-sub';
    b.setAttribute('aria-expanded', 'false');
    b.setAttribute('aria-label', 'Submenu ' + link.textContent.trim());
    b.innerHTML = '<svg viewBox="0 0 12 8" width="12" height="8" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 1.5l5 5 5-5"/></svg>';
    b.addEventListener('click', () => {
      const open = li.classList.toggle('open');
      b.setAttribute('aria-expanded', open);
      li.parentElement.querySelectorAll(':scope > .open').forEach((o) => {
        if (o !== li) { o.classList.remove('open'); o.querySelector(':scope > .open-sub').setAttribute('aria-expanded', 'false'); }
      });
    });
    link.after(b);
  });
  const closeSubs = () => nav.querySelectorAll('.open').forEach((o) => {
    o.classList.remove('open');
    o.querySelector(':scope > .open-sub').setAttribute('aria-expanded', 'false');
  });
  document.addEventListener('click', (e) => { if (!nav.contains(e.target)) closeSubs(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { closeSubs(); setMenu(false); } });

  // Aftellen: opnieuw berekend in de browser, zodat een paginacache geen oude stand toont
  document.querySelectorAll('.count').forEach((el) => {
    const [y, m, d] = el.dataset.day.split('-').map(Number);
    const now = new Date();
    const days = Math.round((Date.UTC(y, m - 1, d) - Date.UTC(now.getFullYear(), now.getMonth(), now.getDate())) / 864e5);
    if (days >= 0) el.textContent = days === 0 ? 'vandaag' : days === 1 ? 'morgen' : `over ${days} dagen`;
  });

  // Kalender (plugin ICS Calendar): 24-uurstijden en het eerste team laten opvallen
  const to24 = (s) => s.replace(/(\d{1,2})[:.](\d{2})\s*([AP])\.?M\.?/gi, (m, h, min, p) => String(h % 12 + (/p/i.test(p) ? 12 : 0)).padStart(2, '0') + ':' + min);
  const team = (window.veloTeam || '').trim().replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const isTeam = team && new RegExp('(^|\\s[-–—]\\s+)' + team + '(?![\\p{L}\\p{N}])', 'iu');
  const fixCalendar = () => document.querySelectorAll('.ics-calendar .event:not([data-velo])').forEach((ev) => {
    ev.dataset.velo = '1';
    ev.querySelectorAll('.time').forEach((t) => {
      const walk = document.createTreeWalker(t, NodeFilter.SHOW_TEXT);
      while (walk.nextNode()) { const v = to24(walk.currentNode.data); if (v !== walk.currentNode.data) walk.currentNode.data = v; }
    });
    const title = ev.querySelector('.title');
    if (title && isTeam && /\s[-–—]\s/.test(title.textContent) && isTeam.test(title.textContent.trim())) ev.classList.add('velo-match');
  });
  if (document.querySelector('.r34ics-ajax-container, .ics-calendar')) {
    fixCalendar();
    new MutationObserver(fixCalendar).observe(document.getElementById('content'), { childList: true, subtree: true });
  }

  // Banner
  const hero = document.querySelector('.hero');
  const slides = hero ? [...hero.querySelectorAll('.slide')] : [];
  if (slides.length < 2) return;
  const tabs = [...hero.querySelectorAll('.tab')];
  const pause = hero.querySelector('.pause');
  let current = 0;

  const show = (n) => {
    current = (n + slides.length) % slides.length;
    slides.forEach((s, i) => { s.classList.toggle('on', i === current); s.inert = i !== current; });
    tabs.forEach((t, i) => {
      t.classList.toggle('on', i === current);
      i === current ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current');
    });
    const next = slides[(current + 1) % slides.length].querySelector('.bg');
    if (next) next.loading = 'eager';
  };
  const play = (on) => {
    hero.classList.toggle('playing', on);
    pause.setAttribute('aria-label', on ? 'Automatisch doorschuiven stoppen' : 'Automatisch doorschuiven starten');
  };

  // De voortgangsbalk is de klok: is hij vol, dan komt de volgende slide.
  hero.addEventListener('animationend', (e) => { if (e.animationName === 'loop') show(current + 1); });
  const seconds = Number(hero.dataset.seconds);
  if (seconds > 0) play(!matchMedia('(prefers-reduced-motion:reduce)').matches); else pause.hidden = true;

  tabs.forEach((t, i) => t.addEventListener('click', () => { play(false); show(i); }));
  pause.addEventListener('click', () => play(!hero.classList.contains('playing')));

  // Even wachten zolang iemand met de muis op een knop staat of met het toetsenbord in de slide zit
  const inside = hero.querySelector('.slides');
  const hold = (on) => hero.classList.toggle('hold', on);
  inside.querySelectorAll('.btns').forEach((b) => { b.addEventListener('mouseenter', () => hold(true)); b.addEventListener('mouseleave', () => hold(false)); });
  inside.addEventListener('focusin', (e) => { if (e.target.matches(':focus-visible')) hold(true); });
  inside.addEventListener('focusout', () => hold(false));

  // Vegen en pijltjes
  let x0 = null, y0 = 0;
  inside.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
  inside.addEventListener('touchend', (e) => {
    if (x0 === null) return;
    const dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) { play(false); show(current + (dx < 0 ? 1 : -1)); }
    x0 = null;
  }, { passive: true });
  hero.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
      play(false);
      show(current + (e.key === 'ArrowRight' ? 1 : -1));
      if (document.activeElement.classList.contains('tab')) tabs[current].focus();
    }
  });
})();
