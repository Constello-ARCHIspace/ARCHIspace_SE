'use strict';
// Landing page: reveal each scene as it arrives, mark the active section dot, and drive the parallax layers.
(() => {
  const scenes = [...document.querySelectorAll('.scene')];
  const dots = [...document.querySelectorAll('.lp-dots a')];
  const nav = document.querySelector('.lp-nav');
  const motion = matchMedia('(prefers-reduced-motion: no-preference)').matches;

  const io = new IntersectionObserver(entries => {
    for (const e of entries) {
      if (!e.isIntersecting) continue;
      e.target.classList.add('in');
      const i = scenes.indexOf(e.target);
      dots.forEach((d, j) => d.classList.toggle('active', j === i));
    }
  }, { threshold: 0.45 });
  scenes.forEach(s => io.observe(s));

  let queued = false;
  const frame = () => {
    queued = false;
    nav.classList.toggle('scrolled', scrollY > 40);
    if (!motion) return;
    const vh = innerHeight;
    for (const s of scenes) {
      const top = s.getBoundingClientRect().top;
      if (top > vh * 1.5 || top < -vh * 1.5) continue; // off screen: skip the work
      // -1 when the scene is a screen above, 0 when aligned, 1 when a screen below; layers move by depth.
      s.style.setProperty('--p', Math.max(-1, Math.min(1, top / vh)).toFixed(3));
    }
  };
  addEventListener('scroll', () => { if (!queued) { queued = true; requestAnimationFrame(frame); } }, { passive: true });
  addEventListener('resize', frame);
  frame();
})();
