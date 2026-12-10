// Help center: filter questions as you type, and open the question named in the URL (#id).
(() => {
  const input = document.getElementById('help-q'), count = document.getElementById('help-count');
  const empty = document.querySelector('[data-help-empty]'), cats = [...document.querySelectorAll('[data-help-cat]')];
  const items = [...document.querySelectorAll('.help-q')].map(d => ({d, text: [...d.querySelectorAll('summary, .help-a p:not(.help-related)')].map(e => e.textContent).join(' ').toLowerCase()}));
  const filter = () => {
    const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
    let shown = 0;
    for (const it of items) { const hit = words.every(w => it.text.includes(w)); it.d.hidden = !hit; if (hit) shown++; }
    for (const c of cats) c.hidden = !c.querySelector('.help-q:not([hidden])');
    empty.hidden = shown > 0;
    count.textContent = words.length ? (shown ? `${shown} answer${shown > 1 ? 's' : ''} found` : '') : '';
    if (words.length && shown === 1) items.find(it => !it.d.hidden).d.open = true;
  };
  const openHash = () => {
    const d = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (!d || !d.classList.contains('help-q')) return;
    if (d.hidden) { input.value = ''; filter(); }
    d.open = true; d.scrollIntoView({block: 'start'}); d.querySelector('summary').focus({preventScroll: true});
  };
  input.addEventListener('input', filter);
  input.form.addEventListener('submit', e => e.preventDefault());
  // A topic link clears the search so the whole topic shows.
  document.querySelector('.help-cats').addEventListener('click', () => { if (input.value) { input.value = ''; filter(); } });
  addEventListener('hashchange', openHash);
  openHash();
})();
