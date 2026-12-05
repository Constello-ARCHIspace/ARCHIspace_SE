'use strict';
// Pointer-driven 3D tilt. Skipped on touch screens and for reduced motion, so those users get flat, static cards.
if (matchMedia('(hover:hover) and (prefers-reduced-motion:no-preference)').matches) {
  document.querySelectorAll('.dash-tile,.dash-card:not(.is-soon),.metric,.queue-card,.story').forEach(el => {
    el.classList.add('tilt');
    el.addEventListener('pointermove', e => {
      const r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      el.style.setProperty('--ry', ((x - .5) * 10).toFixed(2) + 'deg');
      el.style.setProperty('--rx', ((.5 - y) * 10).toFixed(2) + 'deg');
      el.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
      el.style.setProperty('--my', (y * 100).toFixed(1) + '%');
    });
    el.addEventListener('pointerleave', () => ['--rx', '--ry'].forEach(p => el.style.removeProperty(p)));
  });
}
