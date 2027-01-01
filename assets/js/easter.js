(() => {
    'use strict';

    const egg = document.getElementById('egg');
    if (!egg) return;
    egg.classList.remove('no-js');

    const $ = id => document.getElementById(id);
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mqSingle = window.matchMedia('(max-width: 760px)');
    const TURN_MS = reduceMotion ? 50 : 1100;
    
    const rand = (a, b) => a + Math.random() * (b - a);
    const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
    const VOLUME = Number.isFinite(parseFloat(egg.dataset.volume)) ? clamp(parseFloat(egg.dataset.volume), 0, 1) : 0.6;

    const stage = egg.querySelector('.stage');
    const bookWrap = $('book-wrap');
    const book = $('book');
    const prevBtn = $('egg-prev');
    const nextBtn = $('egg-next');
    const label = $('egg-label');
    const audio = $('egg-audio');
    const muteBtn = $('egg-sound');
    const hint = $('egg-hint');
    const ambient = $('egg-canvas');
    const soundEnabled = !!audio && !!muteBtn && !!hint;
    const parallaxEnabled = egg.dataset.parallax !== 'off';
    const sources = Array.from(document.querySelectorAll('#journal-source > .jp'));

    const sprite = (() => {
 const s = document.createElement('canvas');
        s.width = s.height = 64;
        const c = s.getContext('2d');
 const g = c.createRadialGradient(32, 32, 0, 32, 32, 32);
        g.addColorStop(0, 'rgba(255, 252, 225, 1)');
        g.addColorStop(0.12, 'rgba(241, 210, 122, 0.9)');
        g.addColorStop(0.4, 'rgba(225, 170, 70, 0.25)');
 g.addColorStop(1, 'rgba(225, 170, 70, 0)');
        c.fillStyle = g;
        c.fillRect(0, 0, 64, 64);
        return s;
    })();

    let playing = false;
    let blocked = false;
    let muted = false;
    let ac = null;

    function soundOn() {
        return playing && !blocked && !muted;
    }

    function updateSoundUi() {
        if (!soundEnabled) return;
        egg.dataset.sound = soundOn() ? 'on' : 'off';
        muteBtn.querySelector('i').className = 'fas ' + (soundOn() ? 'fa-volume-high' : 'fa-volume-xmark');
        muteBtn.setAttribute('aria-pressed', soundOn() ? 'false' : 'true');
        hint.hidden = !blocked;
        muteBtn.querySelector('span').textContent = soundOn() ? 'Son' : (blocked || !playing ? 'Activer le son' : 'Son coupé');
    }

    function ensureAudioContext() {
 if (!soundEnabled) return;
 try {
            ac = ac || new (window.AudioContext || window.webkitAudioContext)();
     if (ac.resume) ac.resume();
        } catch (_) { }
    }

    function tryAutoplay() {
        audio.muted = false;
        audio.volume = VOLUME;
        audio.play().then(() => {
            playing = true;
     blocked = false;
     updateSoundUi();
 }).catch(err => {
     blocked = true;
     console.warn('[firefly] Lecture automatique refusée par le navigateur :', err && err.name);
     updateSoundUi();
        });
    }

    function unlockSound() {
        ensureAudioContext();
 audio.muted = muted;
        audio.volume = VOLUME;
 audio.play().then(() => {
     playing = true;
     blocked = false;
     updateSoundUi();
        }).catch(err => {
     console.warn('[firefly] Lecture impossible :', err && err.name, err && err.message);
        });
    }

    function toggleSound() {
 if (blocked || !playing) { unlockSound(); return; }
        muted = !muted;
        audio.muted = muted;
        if (!muted && audio.paused) audio.play().catch(() => {});
 updateSoundUi();
    }

    if (muteBtn) muteBtn.addEventListener('click', toggleSound);

    if (audio) audio.addEventListener('error', () => {
        console.warn('[firefly] Impossible de lire /assets/audio/ambient.mp3', audio.error);
        hint.textContent = "Le fichier audio n'a pas pu être chargé.";
        hint.hidden = false;
    });

    document.addEventListener('visibilitychange', () => {
 if (!playing) return;
        if (document.hidden) audio.pause();
        else audio.play().catch(() => {});
    });

    function rustle() {
        if (!soundOn() || !ac) return;
 const dur = 0.38;
        const n = Math.floor(ac.sampleRate * dur);
        const buf = ac.createBuffer(1, n, ac.sampleRate);
        const data = buf.getChannelData(0);
 for (let i = 0; i < n; i++) {
     const env = Math.sin(Math.PI * i / n);
     data[i] = (Math.random() * 2 - 1) * env * env;
        }
        const src = ac.createBufferSource();
        src.buffer = buf;
        const filter = ac.createBiquadFilter();
        filter.type = 'bandpass';
        filter.frequency.value = 2200;
        filter.Q.value = 0.7;
        const gain = ac.createGain();
        gain.gain.value = 0.18;
 src.connect(filter);
        filter.connect(gain);
        gain.connect(ac.destination);
        src.start();
    }

    let leaves = [];
    let single = false;
    let turned = 0;

    function makeFace(src, side) {
 const face = document.createElement('div');
        face.className = 'face face-' + side;
        face.dataset.type = src ? src.dataset.type : 'blank';
        if (src) face.appendChild(src.cloneNode(true));
        return face;
    }

    const maxTurn = () => (single ? leaves.length - 1 : leaves.length);
    const restingZ = k => (k < turned ? k + 1 : leaves.length - k);

    function build() {
        single = mqSingle.matches;
 egg.dataset.mode = single ? 'single' : 'double';
        book.textContent = '';
        leaves = [];

        const list = sources.slice();
        if (!single && list.length % 2) list.splice(list.length - 1, 0, null);

 const per = single ? 1 : 2;
        const count = Math.ceil(list.length / per);
        for (let k = 0; k < count; k++) {
     const leaf = document.createElement('div');
     leaf.className = 'leaf';
     leaf.appendChild(makeFace(list[k * per], 'front'));
     leaf.appendChild(makeFace(single ? null : list[k * per + 1], 'back'));
     book.appendChild(leaf);
     leaves.push(leaf);
        }

        turned = clamp(turned, 0, maxTurn());
        leaves.forEach((leaf, k) => {
     leaf.classList.toggle('is-turned', k < turned);
     leaf.style.zIndex = restingZ(k);
 });
 updateUi();
    }

    function updateUi() {
 const t = turned;
 book.dataset.state = single ? 'mid' : (t === 0 ? 'start' : (t === leaves.length ? 'end' : 'mid'));

        const pages = Math.max(0, sources.length - 2);
        if (t > 0 && window.GKTrack) window.GKTrack.once('easter', 'journal_open');
        if (t === 0) label.textContent = 'Couverture';
        else if (t === maxTurn()) {
     label.textContent = 'Fin';
     if (window.GKTrack) window.GKTrack.once('easter', 'journal_end', true);
        }
        else label.textContent = single ? 'Page ' + t + ' / ' + pages : 'Pages ' + (2 * t - 1) + '–' + (2 * t);

 prevBtn.disabled = t === 0;
        nextBtn.disabled = t === maxTurn();
    }

    function go(dir) {
        const target = turned + dir;
        if (target < 0 || target > maxTurn()) return;
        ensureAudioContext();

        if (soundEnabled && (blocked || !playing)) unlockSound();

 const leaf = dir > 0 ? leaves[turned] : leaves[target];
        leaf.style.zIndex = 500;
 turned = target;
        leaf.classList.toggle('is-turned', dir > 0);
        updateUi();
        rustle();

        clearTimeout(leaf._z);
 leaf._z = setTimeout(() => {
     leaf.style.zIndex = restingZ(leaves.indexOf(leaf));
        }, TURN_MS);
    }

    mqSingle.addEventListener('change', () => {
        const faceIndex = single ? turned : turned * 2;
        turned = mqSingle.matches ? faceIndex : Math.floor(faceIndex / 2);
        build();
    });

    prevBtn.addEventListener('click', () => go(-1));
    nextBtn.addEventListener('click', () => go(1));

    let swiped = false;
    let downX = 0;

    bookWrap.addEventListener('pointerdown', e => { downX = e.clientX; swiped = false; });
    bookWrap.addEventListener('pointerup', e => {
        const dx = e.clientX - downX;
        if (Math.abs(dx) > 50) {
            swiped = true;
            go(dx < 0 ? 1 : -1);
 }
    });

    bookWrap.addEventListener('click', e => {
 if (swiped) { swiped = false; return; }
 if (e.target.closest('a, button')) return;
        const face = e.target.closest('.face');
        if (!face || face.dataset.type === 'blank') return;

        let dir = face.classList.contains('face-back') ? -1 : 1;
        if (single) {
     const r = face.getBoundingClientRect();
     dir = (e.clientX - r.left) / r.width < 0.3 ? -1 : 1;
 }
        go(dir);
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'm' || e.key === 'M') { if (soundEnabled) toggleSound(); return; }
 if (e.key === 'ArrowRight') { go(1); e.preventDefault(); }
        else if (e.key === 'ArrowLeft') { go(-1); e.preventDefault(); }
    });

    const layers = Array.from(stage.querySelectorAll('.scene-layer')).map(el => ({
 el,
        depth: parseFloat(el.dataset.depth) || 10,
        phase: rand(0, 6.28)
    }));

    let smx = 0, smy = 0, tmx = 0, tmy = 0;

    window.addEventListener('pointermove', e => {
        tmx = (e.clientX / window.innerWidth) * 2 - 1;
        tmy = (e.clientY / window.innerHeight) * 2 - 1;
    });

    function paintScene(t) {
        for (const l of layers) {
            const idle = reduceMotion ? 0 : Math.sin(t * 0.0003 + l.phase) * l.depth * 0.1;
     const x = -smx * l.depth + idle;
     const y = -smy * l.depth * 0.4;
     l.el.style.transform = 'translate3d(' + x.toFixed(2) + 'px,' + y.toFixed(2) + 'px,0) scale(1.08)';
        }
    }

    function preload(bg) {
        const m = /url\(["']?(.*?)["']?\)/.exec(bg);
        if (!m) return Promise.resolve();
 return new Promise(resolve => {
     const img = new Image();
            img.onload = img.onerror = () => resolve();
     img.src = m[1];
        });
    }

    let readyDone = false;
    const markReady = () => {
 if (readyDone) return;
        readyDone = true;
        egg.classList.add('is-ready');
    };
    Promise.all(layers.map(l => preload(getComputedStyle(l.el).backgroundImage))).then(markReady);
    setTimeout(markReady, 6000);

    const actx = ambient ? ambient.getContext('2d') : null;
    let AW = 0, AH = 0;
    let flies = [];
    const pointer = { x: -999, y: -999, active: false };
    let lx = window.innerWidth / 2, ly = window.innerHeight * 0.4;

    const makeFly = (x, y) => ({
        x, y,
        vx: rand(-0.3, 0.3), vy: rand(-0.3, 0.3),
        ang: rand(0, 6.28),
        size: rand(14, 28), pulse: rand(0.6, 1.4), ph: rand(0, 6.28)
    });

    function resizeAmbient() {
        if (!actx) return;
 const dpr = Math.min(window.devicePixelRatio || 1, 2);
 AW = window.innerWidth;
        AH = window.innerHeight;
        ambient.width = Math.round(AW * dpr);
        ambient.height = Math.round(AH * dpr);
        actx.setTransform(dpr, 0, 0, dpr, 0, 0);
        lx = AW / 2;
        ly = AH * 0.4;
 const count = Math.round(Math.min(16, AW / 80));
        flies = Array.from({ length: count }, () => makeFly(rand(0, AW), rand(0, AH)));
    }

    function stepFly(f, dt) {
        f.ang += (Math.random() - 0.5) * 0.15;
        f.vx += Math.cos(f.ang) * 0.004 * dt;
        f.vy += Math.sin(f.ang) * 0.004 * dt;

        if (pointer.active) {
     const dx = pointer.x - f.x, dy = pointer.y - f.y;
     const d = Math.hypot(dx, dy);
     if (d < 320 && d > 30) {
         f.vx += (dx / d) * 0.01 * dt;
  f.vy += (dy / d) * 0.01 * dt;
     }
        }

        f.vx *= 0.985;
 f.vy *= 0.985;
        const sp = Math.hypot(f.vx, f.vy);
        if (sp > 1.6) { f.vx *= 1.6 / sp; f.vy *= 1.6 / sp; }

 f.x += f.vx * dt;
 f.y += f.vy * dt;
        if (f.x < -20) f.x = AW + 20;
        if (f.x > AW + 20) f.x = -20;
 if (f.y < -20) f.y = AH + 20;
        if (f.y > AH + 20) f.y = -20;
    }

    function drawAmbient(now, dt) {
        actx.clearRect(0, 0, AW, AH);
        actx.globalCompositeOperation = 'lighter';
        for (const f of flies) {
     stepFly(f, dt);
     const glow = 0.5 + 0.5 * Math.sin(now * 0.002 * f.pulse + f.ph);
     actx.globalAlpha = (0.25 + 0.75 * glow * glow) * 0.8;
     actx.drawImage(sprite, f.x - f.size / 2, f.y - f.size / 2, f.size, f.size);
 }
        actx.globalAlpha = 1;
 actx.globalCompositeOperation = 'source-over';
    }

    window.addEventListener('resize', resizeAmbient);
    window.addEventListener('pointermove', e => {
        pointer.x = e.clientX;
 pointer.y = e.clientY;
        pointer.active = true;
    });
    document.addEventListener('pointerleave', () => { pointer.active = false; });

    let last = 0;
    function frame(now) {
        const dt = Math.min(50, now - last) / 16.67;
        last = now;

        smx += (tmx - smx) * 0.06;
 smy += (tmy - smy) * 0.06;
 if (pointer.active) {
     lx += (pointer.x - lx) * 0.12;
     ly += (pointer.y - ly) * 0.12;
     egg.style.setProperty('--mx', lx.toFixed(1) + 'px');
     egg.style.setProperty('--my', ly.toFixed(1) + 'px');
 }

        if (!document.hidden) {
     if (parallaxEnabled) paintScene(now);
     if (actx && !reduceMotion) drawAmbient(now, dt);
        }
 requestAnimationFrame(frame);
    }

    build();
    resizeAmbient();
    updateSoundUi();
    if (soundEnabled) tryAutoplay();
    requestAnimationFrame(frame);
})();
