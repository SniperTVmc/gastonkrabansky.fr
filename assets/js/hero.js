(() => {
    const hero = document.getElementById('hero');
    const canvas = document.getElementById('hero-canvas');
    if (!hero || !canvas) return;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const SECRET_URL = hero.dataset.secret || '';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const terminal = hero.querySelector('.hero-terminal');
    const title = hero.querySelector('h1');
    const subtitle = hero.querySelector('.hero-content > p');
    const buttons = Array.from(hero.querySelectorAll('.hero-btns .btn'));
    const waveEl = hero.querySelector('.hero-wave');

    const GLYPHS = ['{', '}', '<', '>', '/', '</>', ';', '=', '()', '[]', '0', '1', '#', '$', '=>', '&&', 'fn', 'if'];
    const LINK = 130;

    let w = 0, h = 0, dpr = 1;
    let nodes = [], glyphs = [];
    let px = 0, py = 0, lx = 0, ly = 0, pointerActive = false;
    let raf = 0, last = 0, running = false;
    let secretHover = false, triggered = false, warmed = false;
    let layout = null, layoutAt = -1000;

    const rand = (a, b) => a + Math.random() * (b - a);

    const fly = { x: 0, y: 0, s: Math.random(), dir: Math.random() < 0.5 ? 1 : -1, vis: 0, ph: rand(0, 6.28), flip: 0, hasPos: false };

    const sprite = (() => {
        const s = document.createElement('canvas');
 s.width = s.height = 64;
        const c = s.getContext('2d');
        const g = c.createRadialGradient(32, 32, 0, 32, 32, 32);
        g.addColorStop(0, 'rgba(255, 250, 215, 1)');
        g.addColorStop(0.12, 'rgba(255, 205, 96, 0.9)');
        g.addColorStop(0.4, 'rgba(245, 160, 50, 0.25)');
 g.addColorStop(1, 'rgba(245, 160, 50, 0)');
        c.fillStyle = g;
        c.fillRect(0, 0, 64, 64);
        return s;
    })();

    function resize() {
        const rect = hero.getBoundingClientRect();
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        w = Math.max(1, Math.round(rect.width));
        h = Math.max(1, Math.round(rect.height));
 canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
 ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        px = lx = w / 2;
 py = ly = h * 0.45;

        populate();
        computeLayout();
 if (!running) render(0, 0);
    }

    function newGlyph(anywhere) {
        return {
            ch: GLYPHS[Math.floor(Math.random() * GLYPHS.length)],
     x: rand(0, w), y: anywhere ? rand(0, h) : h + 20,
     vy: rand(0.12, 0.35), size: rand(13, 20),
     a: rand(0.05, 0.13), ph: rand(0, 6.28)
        };
    }

    function populate() {
 const n = Math.round(Math.min(110, Math.max(36, (w * h) / 16000)));
 nodes = Array.from({ length: n }, () => ({
     x: rand(0, w), y: rand(0, h),
     vx: rand(-0.25, 0.25), vy: rand(-0.25, 0.25),
     r: rand(0.9, 2.1)
        }));
        glyphs = Array.from({ length: Math.round(Math.min(26, w / 60)) }, () => newGlyph(true));
    }

    function textRect(el) {
        const range = document.createRange();
 range.selectNodeContents(el);
        return range.getBoundingClientRect();
    }

    function computeLayout() {
 const hr = hero.getBoundingClientRect();
        let l = Infinity, t = Infinity, r = -Infinity, b = -Infinity;
        const add = rc => {
     if (!rc || !rc.width || !rc.height) return;
     l = Math.min(l, rc.left - hr.left);
     t = Math.min(t, rc.top - hr.top);
     r = Math.max(r, rc.right - hr.left);
     b = Math.max(b, rc.bottom - hr.top);
        };
        if (terminal) add(terminal.getBoundingClientRect());
        if (title) add(textRect(title));
        if (subtitle) add(textRect(subtitle));
 buttons.forEach(btn => add(btn.getBoundingClientRect()));

 if (!isFinite(l)) { layout = null; return; }

 const pad = 48;
        const waveH = waveEl ? waveEl.getBoundingClientRect().height : 100;
        layout = {
     l: l - pad, t: t - pad, r: r + pad, b: b + pad,
     minX: w * 0.06, maxX: w * 0.94, minY: 26, maxY: h - waveH - 24
 };
    }

    function perimPoint(s) {
        const L = layout;
        const W = L.r - L.l, H = L.b - L.t;
        let d = (((s % 1) + 1) % 1) * 2 * (W + H);
 if (d < W) return { x: L.l + d, y: L.t };
        d -= W;
        if (d < H) return { x: L.r, y: L.t + d };
 d -= H;
        if (d < W) return { x: L.r - d, y: L.b };
        d -= W;
        return { x: L.l, y: L.b - d };
    }

    function updateFly(t, dt) {
 if (!SECRET_URL) return;
 if (!layout) { fly.vis += (0 - fly.vis) * 0.1; return; }
        if (t - layoutAt > 400) { computeLayout(); layoutAt = t; }
 if (!layout) return;

        if (t > fly.flip) {
     fly.dir = Math.random() < 0.5 ? 1 : -1;
     fly.flip = t + rand(9000, 16000);
 }

 const p0 = perimPoint(fly.s);
        const valid = p0.x >= layout.minX && p0.x <= layout.maxX && p0.y >= layout.minY && p0.y <= layout.maxY;

        const slow = secretHover ? 0.15 : 0.6 + 0.4 * Math.sin(t * 0.0004 + fly.ph);
 fly.s += fly.dir * 0.00022 * dt * (valid ? slow : 6);

        const p = perimPoint(fly.s);
        const tx = p.x + Math.sin(t * 0.0017 + fly.ph) * 7;
        const ty = p.y + Math.cos(t * 0.0011 + fly.ph) * 5;
 if (!fly.hasPos) { fly.x = tx; fly.y = ty; fly.hasPos = true; }

        const k = Math.min(1, 0.08 * dt);
 fly.x += (tx - fly.x) * k;
 fly.y += (ty - fly.y) * k;
        fly.vis += ((valid ? 1 : 0) - fly.vis) * Math.min(1, 0.05 * dt);
    }

    function drawGlyphs(t, dt) {
        ctx.textBaseline = 'middle';
        for (const g of glyphs) {
     g.y -= g.vy * dt;
     if (g.y < -20) Object.assign(g, newGlyph(false));
     ctx.font = g.size + 'px "JetBrains Mono", Consolas, monospace';
     ctx.fillStyle = 'rgba(230, 197, 168, ' + (g.a * (0.6 + 0.4 * Math.sin(t * 0.0008 + g.ph))).toFixed(3) + ')';
     ctx.fillText(g.ch, g.x, g.y);
 }
    }

    function drawNetwork(dt) {
        const LINK2 = LINK * LINK;

        for (const n of nodes) {
     n.x += n.vx * dt;
     n.y += n.vy * dt;
     if (n.x < -10) n.x = w + 10; else if (n.x > w + 10) n.x = -10;
     if (n.y < -10) n.y = h + 10; else if (n.y > h + 10) n.y = -10;

     if (pointerActive) {
         const dx = n.x - px, dy = n.y - py;
  const d2 = dx * dx + dy * dy;
         if (d2 < 8100 && d2 > 1) {
      const d = Math.sqrt(d2);
      n.x += (dx / d) * 0.6 * dt;
      n.y += (dy / d) * 0.6 * dt;
         }
            }
        }

        ctx.lineWidth = 1;
        for (let i = 0; i < nodes.length; i++) {
     const a = nodes[i];
     for (let j = i + 1; j < nodes.length; j++) {
         const b = nodes[j];
         const dx = a.x - b.x, dy = a.y - b.y;
         const d2 = dx * dx + dy * dy;
         if (d2 < LINK2) {
      ctx.strokeStyle = 'rgba(223, 155, 103, ' + ((1 - Math.sqrt(d2) / LINK) * 0.16).toFixed(3) + ')';
      ctx.beginPath();
      ctx.moveTo(a.x, a.y);
      ctx.lineTo(b.x, b.y);
      ctx.stroke();
  }
     }

            if (pointerActive) {
  const dx = a.x - px, dy = a.y - py;
         const d2 = dx * dx + dy * dy;
         if (d2 < 28900) {
      ctx.strokeStyle = 'rgba(230, 197, 168, ' + ((1 - Math.sqrt(d2) / 170) * 0.4).toFixed(3) + ')';
      ctx.beginPath();
      ctx.moveTo(a.x, a.y);
      ctx.lineTo(px, py);
      ctx.stroke();
         }
     }
        }

 ctx.fillStyle = 'rgba(230, 197, 168, 0.55)';
        for (const n of nodes) {
     ctx.beginPath();
     ctx.arc(n.x, n.y, n.r, 0, 6.2832);
     ctx.fill();
        }
    }

    function drawFly(t) {
 if (fly.vis < 0.02) return;
        const glow = 0.5 + 0.5 * Math.sin(t * 0.0018 + fly.ph);
        let size = 30;
 let alpha = (0.5 + 0.3 * glow) * fly.vis;
        if (secretHover) { size = 42; alpha = 0.95 * fly.vis; }

 ctx.globalCompositeOperation = 'lighter';
        ctx.globalAlpha = alpha;
 ctx.drawImage(sprite, fly.x - size / 2, fly.y - size / 2, size, size);
        ctx.globalAlpha = 1;
        ctx.globalCompositeOperation = 'source-over';
    }

    function render(t, dt) {
        ctx.clearRect(0, 0, w, h);
        drawGlyphs(t, dt);
        drawNetwork(dt);
 updateFly(t, dt);
 drawFly(t);
    }

    function frame(now) {
 const dt = Math.min(50, now - last) / 16.67;
        last = now;

 lx += (px - lx) * 0.12;
        ly += (py - ly) * 0.12;
        hero.style.setProperty('--mx', lx.toFixed(1) + 'px');
        hero.style.setProperty('--my', ly.toFixed(1) + 'px');

        render(now, dt);
        raf = requestAnimationFrame(frame);
    }

    function start() {
        if (running || reduceMotion) return;
        running = true;
        last = 0;
        raf = requestAnimationFrame(frame);
    }

    function stop() {
        running = false;
        cancelAnimationFrame(raf);
    }

    function hitSecret(x, y) {
        if (fly.vis < 0.5) return false;
        const dx = x - fly.x, dy = y - fly.y;
        return dx * dx + dy * dy < 676;
    }

    function triggerSecret(x, y) {
 if (triggered) return;
        triggered = true;
        if (window.GKTrack) window.GKTrack.event('easter', 'hero_firefly_click', 0, '', true);
 window.location.href = SECRET_URL;
    }

    function warmUp() {
 warmed = true;
        ['/firefly', '/assets/css/easter.css', '/assets/js/easter.js', '/assets/images/hero-far.webp', '/assets/images/hero-mid.webp', '/assets/images/hero-near.webp'].forEach(href => {
     const link = document.createElement('link');
     link.rel = 'prefetch';
     link.href = href;
     document.head.appendChild(link);
 });
    }

    hero.addEventListener('pointermove', e => {
        const rect = hero.getBoundingClientRect();
        px = e.clientX - rect.left;
 py = e.clientY - rect.top;
 pointerActive = true;

        const hit = hitSecret(px, py);
        if (hit !== secretHover) {
     secretHover = hit;
            hero.classList.toggle('is-secret-hover', hit);
     if (hit && window.GKTrack) window.GKTrack.once('easter', 'hero_firefly_hover');
        }

        if (!warmed && fly.vis > 0.5) {
     const dx = px - fly.x, dy = py - fly.y;
     if (dx * dx + dy * dy < 25600) warmUp();
        }
    });

    hero.addEventListener('pointerleave', () => {
        pointerActive = false;
        px = w / 2; py = h * 0.45;
 if (secretHover) {
     secretHover = false;
     hero.classList.remove('is-secret-hover');
        }
    });

    hero.addEventListener('click', e => {
 if (e.target.closest('a, button')) return;
        const rect = hero.getBoundingClientRect();
        if (hitSecret(e.clientX - rect.left, e.clientY - rect.top)) {
     triggerSecret(e.clientX, e.clientY);
 }
    });

    window.addEventListener('pageshow', e => {
        if (!e.persisted) return;
        triggered = false;
    });

    window.addEventListener('resize', resize);

    if ('IntersectionObserver' in window) {
        new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) start(); else stop();
        }, { threshold: 0.05 }).observe(hero);
    }
    document.addEventListener('visibilitychange', () => {
 if (document.hidden) stop(); else start();
    });

    resize();
    start();

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => { computeLayout(); if (!running) render(0, 0); });
    }

    const typed = document.getElementById('hero-typed');
    if (typed && !reduceMotion) {
 const phrases = (typed.dataset.phrases || '').split('|').filter(Boolean);
        if (phrases.length > 1) {
     let p = 0, c = 0, deleting = false;
     const tick = () => {
         const s = phrases[p];
         c += deleting ? -1 : 1;
  typed.textContent = s.slice(0, c);
         let delay = deleting ? 35 : 70;
         if (!deleting && c === s.length) { deleting = true; delay = 1700; }
         else if (deleting && c === 0) { deleting = false; p = (p + 1) % phrases.length; delay = 350; }
         setTimeout(tick, delay);
     };
     setTimeout(tick, 1800);
        }
    }
})();
