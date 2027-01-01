(() => {
    'use strict';

    const script = document.currentScript || document.querySelector('script[data-gk-analytics]');
    if (!script || window.GKTrack || navigator.webdriver) return;
    if (/^\/admin(\/|$)/.test(location.pathname)) return;

    const ENDPOINT = script.dataset.endpoint || '/api/analytics/collect';
    const PENDING = script.dataset.pending || 'collect';
    const ANON_ON_REFUSAL = script.dataset.anon !== '0';
    const CONSENT_COOKIE = 'gk_consent';
    const VISITOR_COOKIE = 'gk_vid';
    const HEARTBEAT_FIRST = 10;
    const HEARTBEAT_EVERY = 15;
    const MAX_ACTIVE = 1800;
    const FILE_RE = /\.(pdf|docx?|xlsx?|pptx?|odt|ods|zip|rar|7z|csv|txt)$/i;

    const getCookie = name => {
        const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return match ? match[1] : '';
    };
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    const setCookie = (name, value, days) => {
 document.cookie = name + '=' + value + '; path=/; max-age=' + days * 86400 + '; SameSite=Lax' + secure;
    };
    const deleteCookie = name => {
        document.cookie = name + '=; path=/; max-age=0; SameSite=Lax' + secure;
    };

    const memory = {};
    const storage = (() => {
 try {
     sessionStorage.setItem('__gk', '1');
     sessionStorage.removeItem('__gk');
            return sessionStorage;
        } catch (_) {
     return null;
        }
    })();
    const read = key => (storage ? storage.getItem(key) : (memory[key] ?? null));
    const write = (key, value) => {
 if (storage) storage.setItem(key, value);
 else memory[key] = value;
    };
    const erase = key => {
 if (storage) storage.removeItem(key);
        else delete memory[key];
    };

    const randomHex = length => {
 const bytes = new Uint8Array(Math.ceil(length / 2));
 if (window.crypto && crypto.getRandomValues) crypto.getRandomValues(bytes);
 else for (let i = 0; i < bytes.length; i++) bytes[i] = Math.floor(Math.random() * 256);
 return Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('').slice(0, length);
    };

    const sessionId = () => {
 let sid = read('gk_sid');
 if (!sid) {
     sid = randomHex(24);
     write('gk_sid', sid);
 }
        return sid;
    };

    const consentState = () => {
        const match = /^v1:([01])/.exec(getCookie(CONSENT_COOKIE));
 if (!match) return 'pending';
        return match[1] === '1' ? 'granted' : 'denied';
    };

    const modeFor = state => {
        if (state === 'granted') return 'full';
        if (state === 'denied') return ANON_ON_REFUSAL ? 'anon' : 'off';
        return PENDING === 'collect' ? 'full' : (PENDING === 'anonymous' ? 'anon' : 'off');
    };

    let mode = modeFor(consentState());

    const visitorId = () => {
 if (mode !== 'full') return '';
        let vid = getCookie(VISITOR_COOKIE);
 if (!/^[a-f0-9]{16,40}$/.test(vid)) {
     vid = randomHex(24);
     setCookie(VISITOR_COOKIE, vid, 395);
 }
        return vid;
    };

    const cleanReferrer = () => {
        if (!document.referrer) return '';
 try {
     const url = new URL(document.referrer);
     return url.origin === location.origin ? url.origin + url.pathname : url.origin + '/';
        } catch (_) {
     return '';
        }
    };

    const readUtm = () => {
        const params = new URLSearchParams(location.search);
        const utm = {};
        ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(key => {
     const value = params.get(key);
     if (value) utm[key] = value.slice(0, 120);
 });
 return utm;
    };

    const context = () => ({
        path: location.pathname,
        ref: cleanReferrer(),
 utm: readUtm(),
        lang: (navigator.language || '').slice(0, 8)
    });

    const transmit = body => {
        const json = JSON.stringify(body);
 if (navigator.sendBeacon) {
     try {
  if (navigator.sendBeacon(ENDPOINT, new Blob([json], { type: 'text/plain;charset=UTF-8' }))) return;
     } catch (_) {}
 }
        try {
     fetch(ENDPOINT, {
         method: 'POST',
  body: json,
  headers: { 'Content-Type': 'text/plain;charset=UTF-8' },
         keepalive: true,
         credentials: 'same-origin'
     }).catch(() => {});
        } catch (_) {}
    };

    let queue = [];
    let flushTimer = 0;

    const flush = () => {
        clearTimeout(flushTimer);
        flushTimer = 0;
        if (!queue.length || mode !== 'full') return;
 const events = queue.splice(0, 8);
        const body = { sid: sessionId(), c: context(), e: events };
        const vid = visitorId();
 if (vid) body.vid = vid;
 transmit(body);
        if (queue.length) flush();
    };

    const enqueue = (event, flushNow) => {
        if (mode !== 'full') return;
        queue.push(event);
        if (flushNow) flush();
        else if (!flushTimer) flushTimer = setTimeout(flush, 80);
    };

    const page = { id: '', active: 0, sentActive: 0, maxScroll: 0, milestones: new Set(), once: new Set(), isNotFound: false };

    const track = (type, name, value, meta, flushNow) => {
        if (mode !== 'full') return;
 const event = { t: type, pv: page.id, p: location.pathname };
        if (name) event.n = String(name).slice(0, 120);
        if (value) event.v = Math.round(value);
        if (meta) event.m = String(meta).slice(0, 190);
        enqueue(event, !!flushNow);
    };

    const sendAnonHit = () => {
 if (page.isNotFound) return;
        transmit({ m: 'anon', c: { path: location.pathname } });
    };

    const scrollMetrics = () => {
        if (mode !== 'full') return;
 const root = document.documentElement;
        const height = Math.max(root.scrollHeight, document.body ? document.body.scrollHeight : 0);
        const viewport = window.innerHeight || root.clientHeight;
        if (height - viewport < 40) {
     page.maxScroll = 100;
     return;
        }
 const percent = Math.min(100, Math.round(((window.scrollY || root.scrollTop) + viewport) / height * 100));
        page.maxScroll = Math.max(page.maxScroll, percent);
        [25, 50, 75, 100].forEach(milestone => {
     const reached = milestone === 100 ? percent >= 98 : percent >= milestone;
     if (reached && !page.milestones.has(milestone)) {
  page.milestones.add(milestone);
  track('scroll', '', milestone);
     }
 });
    };

    const sendEngagement = flushNow => {
        if (mode !== 'full' || page.active <= 0 || page.active === page.sentActive || page.isNotFound) return;
        page.sentActive = page.active;
 enqueue({ t: 'engage', pv: page.id, p: location.pathname, d: page.active, s: page.maxScroll }, !!flushNow);
    };

    const startPage = () => {
        page.id = randomHex(12);
        page.active = 0;
 page.sentActive = 0;
 page.maxScroll = 0;
        page.milestones = new Set();
 page.once = new Set();
        page.isNotFound = !!document.body && document.body.dataset.page === '404';

        if (mode === 'anon') {
     sendAnonHit();
     return;
        }
 if (mode !== 'full') return;

        if (page.isNotFound) {
     track('not_found', location.pathname);
     return;
        }
        track('page_view');
        if (location.pathname.replace(/\/$/, '') === '/firefly') track('easter', 'firefly_open');
 setTimeout(scrollMetrics, 400);
    };

    setInterval(() => {
        if (mode !== 'full' || document.visibilityState !== 'visible' || page.active >= MAX_ACTIVE || page.isNotFound) return;
        page.active++;
 if (page.active === HEARTBEAT_FIRST || (page.active > HEARTBEAT_FIRST && (page.active - HEARTBEAT_FIRST) % HEARTBEAT_EVERY === 0)) {
     sendEngagement(false);
        }
    }, 1000);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
     sendEngagement(false);
     flush();
        }
    });
    window.addEventListener('pagehide', () => {
        sendEngagement(false);
        flush();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) startPage();
    });

    let scrollQueued = false;
    window.addEventListener('scroll', () => {
        if (scrollQueued || mode !== 'full') return;
 scrollQueued = true;
        requestAnimationFrame(() => {
     scrollQueued = false;
     scrollMetrics();
        });
    }, { passive: true });

    const classifyLink = anchor => {
 let url;
        try {
     url = new URL(anchor.href, location.href);
        } catch (_) {
     return;
 }
        if (url.protocol === 'mailto:') return track('click', 'mailto', 0, '', true);
 if (url.protocol === 'tel:') return track('click', 'tel', 0, '', true);
        if (url.protocol !== 'http:' && url.protocol !== 'https:') return;

        const isFile = FILE_RE.test(url.pathname) || anchor.hasAttribute('download');
        if (url.origin === location.origin) {
     if (isFile) track('download', url.pathname, 0, anchor.hasAttribute('download') ? 'download' : 'open', true);
     return;
        }
 const host = url.hostname.replace(/^www\./, '');
 if (isFile) track('download', host + url.pathname, 0, 'external', true);
 else track('outbound', host, 0, url.pathname, true);
    };

    const onClick = event => {
 if (mode !== 'full' || event.button > 1 || !event.target || !event.target.closest) return;
        const tracked = event.target.closest('[data-track]');
        if (tracked) {
     const label = tracked.getAttribute('data-track');
     if (label) track('click', label, 0, tracked.tagName.toLowerCase(), true);
 }
        const anchor = event.target.closest('a[href]');
        if (anchor) classifyLink(anchor);
    };
    document.addEventListener('click', onClick, true);
    document.addEventListener('auxclick', onClick, true);

    const watchContactForm = () => {
 const form = document.getElementById('contact-form');
 if (!form) return;
 let started = false;
        form.addEventListener('focusin', () => {
     if (started) return;
     started = true;
     track('contact', 'form_start');
 });
        form.addEventListener('submit', () => track('contact', 'form_submit', 0, '', true));
        if (document.querySelector('.form-message.error')) track('contact', 'form_error');

        const nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
 const reloaded = nav && nav.type === 'reload';
 if (new URLSearchParams(location.search).has('sent') && document.querySelector('.form-message.success') && !reloaded) {
     track('contact', 'form_sent');
        }
    };

    document.addEventListener('gk:consent-change', event => {
        const analytics = !!(event.detail && event.detail.analytics);
 const before = mode;
        transmit({ m: 'consent', d: analytics ? 'accept' : 'refuse' });

 if (analytics) {
     mode = 'full';
     visitorId();
     if (before !== 'full') {
  startPage();
  watchContactForm();
     }
     return;
        }

        const sid = read('gk_sid');
        const vid = getCookie(VISITOR_COOKIE);
 if (sid || vid) transmit({ m: 'forget', sid: sid || '', vid: vid || '' });
 queue = [];
 erase('gk_sid');
        deleteCookie(VISITOR_COOKIE);
        mode = modeFor('denied');
        if (mode === 'anon' && before !== 'anon') sendAnonHit();
    });

    window.GKTrack = {
        event: (type, name, value, meta, flushNow) => track(type, name, value, meta, flushNow),
 once(type, name, flushNow) {
     const key = type + ':' + name;
     if (page.once.has(key)) return;
     page.once.add(key);
     track(type, name, 0, '', flushNow);
 }
    };

    const init = () => {
        startPage();
        watchContactForm();
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
