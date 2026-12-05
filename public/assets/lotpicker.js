'use strict';
// Lot location picker for blueprint uploads: OpenStreetMap tiles via tile.php, address search via geocode.php,
// device location, and click-to-pin. The lat/lng inputs stay the real (required) form fields.
(() => {
  const box = document.querySelector('[data-lot-picker]');
  if (!box) return;
  const map = box.querySelector('.lot-map'), layer = map.querySelector('.lot-tiles'), pin = map.querySelector('.lot-pin');
  const lat = box.querySelector('[name=lat]'), lng = box.querySelector('[name=lng]'), status = box.querySelector('.lot-status');
  const results = box.querySelector('.lot-results'), query = box.querySelector('.lot-query');
  const TILE = 256;
  // Default view: Zamboanga City, where the installed Project NOAH data is.
  let z = 13, center = project(6.9214, 122.079, 13);

  function project(la, lo, zoom) {
    const s = TILE * 2 ** zoom, r = Math.sin(la * Math.PI / 180);
    return { x: (lo + 180) / 360 * s, y: (0.5 - Math.log((1 + r) / (1 - r)) / (4 * Math.PI)) * s };
  }
  function unproject(x, y, zoom) {
    const s = TILE * 2 ** zoom, n = Math.PI - 2 * Math.PI * y / s;
    return [180 / Math.PI * Math.atan(Math.sinh(n)), x / s * 360 - 180];
  }
  function picked() {
    const a = parseFloat(lat.value), b = parseFloat(lng.value);
    return Number.isFinite(a) && Number.isFinite(b) && Math.abs(a) <= 85 && Math.abs(b) <= 180 ? [a, b] : null;
  }
  function draw() {
    const w = map.clientWidth, h = map.clientHeight, max = TILE * 2 ** z;
    const left = center.x - w / 2, top = center.y - h / 2;
    const frag = document.createDocumentFragment();
    for (let tx = Math.floor(left / TILE); tx <= Math.floor((left + w) / TILE); tx++) {
      for (let ty = Math.floor(top / TILE); ty <= Math.floor((top + h) / TILE); ty++) {
        if (ty < 0 || ty >= 2 ** z) continue;
        const wrap = ((tx % 2 ** z) + 2 ** z) % 2 ** z, img = new Image(TILE, TILE);
        img.alt = ''; img.draggable = false; img.src = `tile.php?z=${z}&x=${wrap}&y=${ty}`;
        img.style.transform = `translate(${Math.round(tx * TILE - left)}px,${Math.round(ty * TILE - top)}px)`;
        frag.append(img);
      }
    }
    layer.replaceChildren(frag);
    const p = picked();
    if (p) {
      const q = project(p[0], p[1], z);
      pin.hidden = false;
      pin.style.transform = `translate(${Math.round(q.x - left)}px,${Math.round(q.y - top)}px)`;
    } else pin.hidden = true;
    if (center.y < 0 || center.y > max) center.y = Math.max(0, Math.min(max, center.y));
  }
  function setPin(a, b, note) {
    lat.value = a.toFixed(6); lng.value = b.toFixed(6);
    status.textContent = note || `Lot set at ${a.toFixed(5)}, ${b.toFixed(5)}.`;
    draw();
  }
  function goTo(a, b, zoom) { z = zoom; center = project(a, b, z); draw(); }
  function zoomBy(d) {
    const nz = Math.max(4, Math.min(18, z + d)); if (nz === z) return;
    const c = unproject(center.x, center.y, z); z = nz; center = project(c[0], c[1], z); draw();
  }

  // Drag to pan; a press without movement places the pin.
  let drag = null;
  map.addEventListener('pointerdown', e => { if (e.target.closest('button')) return; drag = { x: e.clientX, y: e.clientY, cx: center.x, cy: center.y, moved: false }; map.setPointerCapture(e.pointerId); });
  map.addEventListener('pointermove', e => {
    if (!drag) return;
    const dx = e.clientX - drag.x, dy = e.clientY - drag.y;
    if (Math.abs(dx) + Math.abs(dy) > 4) drag.moved = true;
    if (drag.moved) { center = { x: drag.cx - dx, y: drag.cy - dy }; draw(); }
  });
  map.addEventListener('pointerup', e => {
    if (drag && !drag.moved) {
      const r = map.getBoundingClientRect(), c = unproject(center.x - r.width / 2 + (e.clientX - r.left), center.y - r.height / 2 + (e.clientY - r.top), z);
      setPin(c[0], c[1]);
    }
    drag = null;
  });
  map.addEventListener('wheel', e => { e.preventDefault(); zoomBy(e.deltaY < 0 ? 1 : -1); }, { passive: false });
  box.querySelector('.lot-zoom-in').addEventListener('click', () => zoomBy(1));
  box.querySelector('.lot-zoom-out').addEventListener('click', () => zoomBy(-1));
  for (const input of [lat, lng]) input.addEventListener('change', () => { const p = picked(); if (p) goTo(p[0], p[1], Math.max(z, 16)); });

  box.querySelector('.lot-locate').addEventListener('click', () => {
    if (!navigator.geolocation) { status.textContent = 'This browser cannot share its location. Search the address or click the map instead.'; return; }
    status.textContent = 'Finding your location…';
    navigator.geolocation.getCurrentPosition(
      p => { goTo(p.coords.latitude, p.coords.longitude, 17); setPin(p.coords.latitude, p.coords.longitude, `Lot set to your location (±${Math.round(p.coords.accuracy)} m). Drag the map and click to adjust.`); },
      () => { status.textContent = 'Location was not shared. Search the address or click the map instead.'; },
      { enableHighAccuracy: true, timeout: 10000 });
  });

  // Address search: only when the button is pressed, as OpenStreetMap Nominatim asks.
  async function search() {
    const q = query.value.trim(); if (q.length < 3) { status.textContent = 'Type at least 3 characters of the address.'; return; }
    status.textContent = 'Searching…'; results.replaceChildren();
    try {
      const c = unproject(center.x, center.y, z);
      const r = await fetch('geocode.php?q=' + encodeURIComponent(q) + '&near=' + c[0].toFixed(4) + ',' + c[1].toFixed(4));
      const d = await r.json().catch(() => ({}));
      if (!r.ok) { status.textContent = d.error || 'Address search is unavailable right now. Click the map instead.'; return; }
      const list = Array.isArray(d.results) ? d.results : [];
      status.textContent = list.length ? 'Choose the matching place, then click the exact lot on the map.' : 'No match. Try a nearby landmark, or click the map.';
      for (const hit of list.slice(0, 5)) {
        const b = document.createElement('button'); b.type = 'button'; b.textContent = hit.name;
        b.addEventListener('click', () => { goTo(hit.lat, hit.lng, 17); setPin(hit.lat, hit.lng, 'Moved to the address. Click the exact lot to fine-tune.'); results.replaceChildren(); });
        results.append(b);
      }
    } catch { status.textContent = 'Address search failed. Click the map instead.'; }
  }
  box.querySelector('.lot-search').addEventListener('click', search);
  query.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); search(); } });

  const start = picked(); if (start) goTo(start[0], start[1], 16); else draw();
  addEventListener('resize', draw);
})();
