(() => {
    const root = document.querySelector('[data-scroll-trail]');
    if (!root) return;

    const svg = root.querySelector('svg');
    const guide = root.querySelector('.trail-guide');
    const drawn = root.querySelector('.trail-drawn');
    const hit = root.querySelector('.trail-hit');
    const moth = root.querySelector('.trail-moth');
    if (!svg || !guide || !drawn || !moth) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const wide = window.matchMedia('(min-width: 1101px)');
    const W = 44;
    const MOTH_W = 26;
    const MOTH_H = MOTH_W * 983 / 635;

    let height = 0, yStart = 0, yEnd = 0, len = 0;
    let target = 0, progress = 0;
    let raf = 0, stopTimer = 0;
    let dragging = false;

    function buildPath() {
 height = root.clientHeight;
        if (height < 120) return;

        yStart = MOTH_H / 2 + 2;
        yEnd = height - MOTH_H / 2 - 2;
        const span = yEnd - yStart;
        const n = Math.max(2, Math.round(span / 90));
        const step = span / n;

        svg.setAttribute('viewBox', '0 0 ' + W + ' ' + height);

 let d = 'M' + (W / 2) + ',' + yStart.toFixed(1) +
     ' Q' + (W / 2 + 14) + ',' + (yStart + step / 2).toFixed(1) + ' ' + (W / 2) + ',' + (yStart + step).toFixed(1);
 for (let i = 2; i <= n; i++) {
     d += ' T' + (W / 2) + ',' + (yStart + step * i).toFixed(1);
        }

 guide.setAttribute('d', d);
        drawn.setAttribute('d', d);
        if (hit) hit.setAttribute('d', d);
 len = drawn.getTotalLength();
        drawn.style.strokeDasharray = len;
        paint(progress);
    }

    function paint(p) {
        if (!len) return;
        drawn.style.strokeDashoffset = (len * (1 - p)).toFixed(2);

        const at = len * p;
        const a = drawn.getPointAtLength(at);
 const b = drawn.getPointAtLength(Math.min(len, at + 2));
        const angle = Math.atan2(b.y - a.y, b.x - a.x) * 180 / Math.PI;

        moth.style.transform =
     'translate(' + (a.x - MOTH_W / 2).toFixed(1) + 'px,' + (a.y - MOTH_H / 2).toFixed(1) + 'px) rotate(' + (angle + 90).toFixed(1) + 'deg)';
    }

    function maxScroll() {
        return Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
    }

    function readScroll() {
        const max = maxScroll();
        target = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
 root.classList.toggle('is-on', window.scrollY > 120 || dragging);
    }

    function loop() {
        const diff = target - progress;
 if (Math.abs(diff) < 0.0008) {
     progress = target;
     paint(progress);
     raf = 0;
     return;
        }
        progress += diff * (reduceMotion ? 1 : 0.12);
        paint(progress);
 raf = requestAnimationFrame(loop);
    }

    function onScroll() {
        readScroll();
        if (!reduceMotion) {
     root.classList.add('is-moving');
     clearTimeout(stopTimer);
     stopTimer = setTimeout(() => root.classList.remove('is-moving'), 220);
 }
        if (!dragging && !raf) raf = requestAnimationFrame(loop);
    }

    function scrollToClientY(clientY) {
 const rect = root.getBoundingClientRect();
        const p = Math.min(1, Math.max(0, (clientY - rect.top - yStart) / (yEnd - yStart)));
        window.scrollTo({ top: p * maxScroll(), behavior: 'instant' });
        target = progress = p;
        paint(p);
    }

    function startDrag(e) {
        dragging = true;
 root.classList.add('is-dragging', 'is-on');
        scrollToClientY(e.clientY);
 e.preventDefault();
    }

    function endDrag() {
 if (!dragging) return;
        dragging = false;
        root.classList.remove('is-dragging');
        readScroll();
    }

    moth.addEventListener('pointerdown', startDrag);
    if (hit) hit.addEventListener('pointerdown', startDrag);
    window.addEventListener('pointermove', e => { if (dragging) scrollToClientY(e.clientY); });
    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', endDrag);

    function syncMode() {
 document.documentElement.classList.toggle('has-trail', wide.matches);
        if (wide.matches) {
     buildPath();
     readScroll();
     progress = target;
     paint(progress);
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', () => { if (wide.matches) { buildPath(); readScroll(); } });
    wide.addEventListener('change', syncMode);

    syncMode();
})();
