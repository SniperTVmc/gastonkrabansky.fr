(() => {
    'use strict';

    const PALETTE = ['#df9b67', '#5b9f72', '#e6c5a8', '#e5a954', '#8c5837', '#bcb2ab', '#c88452'];
    const NS = 'http://www.w3.org/2000/svg';
    const dayFormat = new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: 'short' });
    const fullFormat = new Intl.DateTimeFormat('fr-FR', { weekday: 'short', day: '2-digit', month: 'long', year: 'numeric' });
    const number = new Intl.NumberFormat('fr-FR');

    const readJson = id => {
        const node = document.getElementById(id);
        if (!node) return null;
        try {
     return JSON.parse(node.textContent || 'null');
 } catch (_) {
     return null;
 }
    };

    const toDate = iso => new Date(iso + 'T12:00:00');
    const escapeHtml = value => String(value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const niceMax = value => {
 if (value <= 4) return 4;
 
        const unit = Math.pow(10, Math.floor(Math.log10(value / 4)));
        const factor = [1, 2, 2.5, 5, 10].find(f => f * unit * 4 >= value) || 10;
        return factor * unit * 4;
    };

    function drawLine(el, labels, series) {
        const W = 800, H = 270, P = { l: 46, r: 14, t: 14, b: 30 };
 const peak = Math.max(1, ...series.flatMap(s => s.data));
        const max = niceMax(peak);
        const n = labels.length;
        const innerW = W - P.l - P.r;
        const innerH = H - P.t - P.b;
        const x = i => P.l + (n > 1 ? i * innerW / (n - 1) : innerW / 2);
        const y = v => P.t + (1 - v / max) * innerH;

        let svg = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Graphique d’évolution" preserveAspectRatio="none">`;
        for (let g = 0; g <= 4; g++) {
     const value = max * g / 4;
     svg += `<line class="an-grid-line" x1="${P.l}" x2="${W - P.r}" y1="${y(value)}" y2="${y(value)}"/>`;
     svg += `<text class="an-axis" x="${P.l - 8}" y="${y(value) + 4}" text-anchor="end">${number.format(Math.round(value))}</text>`;
 }
        const ticks = Math.min(n, 7);
 for (let t = 0; t < ticks; t++) {
     const i = ticks === 1 ? 0 : Math.round(t * (n - 1) / (ticks - 1));
     svg += `<text class="an-axis" x="${x(i)}" y="${H - 8}" text-anchor="middle">${dayFormat.format(toDate(labels[i]))}</text>`;
        }

        const gradientId = 'an-g-' + Math.random().toString(36).slice(2, 8);
        svg += `<defs><linearGradient id="${gradientId}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${series[0].color}" stop-opacity=".28"/><stop offset="1" stop-color="${series[0].color}" stop-opacity="0"/></linearGradient></defs>`;

        series.forEach((s, index) => {
     if (!s.data.length) return;
     const points = s.data.map((v, i) => `${x(i).toFixed(1)},${y(v).toFixed(1)}`);
     if (index === 0 && !s.dashed && n > 1) {
         svg += `<polygon points="${P.l},${y(0)} ${points.join(' ')} ${x(n - 1)},${y(0)}" fill="url(#${gradientId})"/>`;
     }
     svg += `<polyline class="an-line${s.dashed ? ' is-dashed' : ''}" stroke="${s.color}" points="${points.join(' ')}"/>`;
 });
        svg += `<line class="an-cursor" x1="0" x2="0" y1="${P.t}" y2="${H - P.b}"/>`;
 series.forEach(s => { svg += `<circle class="an-dot" r="4.5" fill="${s.color}" cx="0" cy="0"/>`; });
        svg += '<rect class="an-hit" x="0" y="0" width="' + W + '" height="' + H + '" fill="transparent"/></svg>';

        el.innerHTML = svg + '<div class="an-tooltip" role="status"></div>';
        const root = el.querySelector('svg');
        const tooltip = el.querySelector('.an-tooltip');
        const cursor = root.querySelector('.an-cursor');
        const dots = root.querySelectorAll('.an-dot');

 const move = event => {
     const rect = root.getBoundingClientRect();
     const px = (event.clientX - rect.left) / rect.width * W;
     const i = Math.max(0, Math.min(n - 1, Math.round((px - P.l) / (innerW / Math.max(1, n - 1)))));
     cursor.setAttribute('x1', x(i));
     cursor.setAttribute('x2', x(i));
     dots.forEach((dot, k) => {
         dot.setAttribute('cx', x(i));
  dot.setAttribute('cy', y(series[k].data[i] || 0));
     });
     let html = `<strong>${escapeHtml(fullFormat.format(toDate(labels[i])))}</strong>`;
     series.forEach(s => {
  const when = s.labels && s.labels[i] ? ` <small>(${escapeHtml(dayFormat.format(toDate(s.labels[i])))})</small>` : '';
  html += `<span><span><i class="an-swatch" style="background:${s.color}"></i>${escapeHtml(s.name)}${when}</span><b>${number.format(s.data[i] || 0)}</b></span>`;
     });
     tooltip.innerHTML = html;
     const left = x(i) / W * rect.width;
     tooltip.style.left = Math.min(Math.max(8, left + 14), rect.width - tooltip.offsetWidth - 8) + 'px';
     tooltip.style.top = '10px';
     el.classList.add('is-hover');
 };
        root.addEventListener('pointermove', move);
        root.addEventListener('pointerleave', () => el.classList.remove('is-hover'));
    }

    function drawDonut(el, rows, labelMap) {
        const total = rows.reduce((sum, r) => sum + Number(r.value), 0);
        if (!total) {
     el.innerHTML = '<p class="an-empty">Aucune donnée sur cette période.</p>';
     return;
 }
        let offset = 0;
 let circles = '<circle class="an-donut-bg" cx="21" cy="21" r="15.9155"/>';
        let list = '';
        rows.forEach((row, i) => {
     const percent = Number(row.value) / total * 100;
     const color = PALETTE[i % PALETTE.length];
     circles += `<circle cx="21" cy="21" r="15.9155" stroke="${color}" stroke-dasharray="${percent.toFixed(2)} ${(100 - percent).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}"/>`;
     offset += percent;
     const label = (labelMap && labelMap[row.label]) || row.label;
     list += `<li><i style="background:${color}"></i><span>${escapeHtml(label)}</span><b>${percent.toFixed(percent < 10 ? 1 : 0)} %</b></li>`;
        });
        el.innerHTML = `<div class="an-donut-wrap"><svg viewBox="0 0 42 42" role="img" aria-label="Répartition">${circles}</svg><ul class="an-donut-list">${list}</ul></div>`;
    }

    function initDashboard(scope = document) {
        const data = {};
 scope.querySelectorAll('script.an-json').forEach(node => {
     try { Object.assign(data, JSON.parse(node.textContent || '{}')); } catch (_) {}
        });
 if (!Object.keys(data).length) return;

        const metricNames = { sessions: 'Sessions', visitors: 'Visiteurs', pageviews: 'Pages vues' };
 const lineEl = scope.querySelector('[data-chart="timeseries"]');
        if (lineEl && data.series) {
     const render = metric => {
         const series = [{ name: metricNames[metric], data: data.series[metric], color: PALETTE[0] }];
         if (data.prev_series) {
      series.push({ name: 'Période précédente', data: data.prev_series[metric], labels: data.prev_series.labels, color: PALETTE[5], dashed: true });
         }
         drawLine(lineEl, data.series.labels, series);
         const legend = scope.querySelector('[data-chart-legend]');
         if (legend) {
      legend.innerHTML = series.map(s => `<li><i style="background:${s.color}"></i>${escapeHtml(s.name)}</li>`).join('');
  }
     };
     scope.querySelectorAll('[data-metric]').forEach(button => {
         button.addEventListener('click', event => {
      event.preventDefault();
      scope.querySelectorAll('[data-metric]').forEach(b => b.classList.toggle('active', b === button));
      render(button.dataset.metric);
  });
     });
     render('sessions');
 }

        scope.querySelectorAll('[data-chart="donut"]').forEach(el => {
     drawDonut(el, data[el.dataset.source] || [], data.labels && data.labels[el.dataset.source]);
 });
    }

    function initSimpleLines(scope = document) {
 scope.querySelectorAll('[data-chart="lines"]').forEach(el => {
     const data = readJson(el.dataset.source);
     if (!data || !data.series) return;
     const series = data.series.map((s, i) => ({ name: s.name, data: s.data, color: s.color || PALETTE[i % PALETTE.length], dashed: !!s.dashed, labels: s.labels }));
     if (!series.length) {
         el.innerHTML = '<p class="an-empty">Aucune donnée sur cette période.</p>';
  return;
     }
     drawLine(el, data.labels, series);
     const legend = document.querySelector(`[data-chart-legend="${el.dataset.source}"]`);
     if (legend) legend.innerHTML = series.map(s => `<li><i style="background:${s.color}"></i>${escapeHtml(s.name)}</li>`).join('');
        });
    }

    function initCopy(scope = document) {
        scope.querySelectorAll('[data-copy]').forEach(button => {
     button.addEventListener('click', async () => {
         const selector = button.dataset.copy;
  let source = null;
         if (selector.startsWith('#')) {
      try { source = document.querySelector(selector); } catch (_) { source = null; }
         }
         const text = source ? (source.value ?? source.textContent) : button.dataset.copy;
         try {
      await navigator.clipboard.writeText(String(text).trim());
  } catch (_) {
      const area = document.createElement('textarea');
      area.value = String(text).trim();
      document.body.appendChild(area);
      area.select();
      document.execCommand('copy');
      area.remove();
         }
         const original = button.innerHTML;
  button.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i> Copié';
         setTimeout(() => { button.innerHTML = original; }, 1600);
     });
        });
    }

    function initUtmBuilder() {
        const form = document.querySelector('[data-utm-builder]');
 if (!form) return;
 const base = form.dataset.base || location.origin;
        const field = name => form.elements[name];
 const slugify = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
        const touched = { slug: field('slug').value !== '', utm_campaign: field('utm_campaign').value !== '' };

        form.querySelectorAll('[data-channel-group]').forEach(tab => {
     tab.addEventListener('click', () => {
  const key = tab.dataset.channelGroup;
  form.querySelectorAll('[data-channel-group]').forEach(t => {
      const active = t === tab;
      t.classList.toggle('is-active', active);
      t.setAttribute('aria-selected', active ? 'true' : 'false');
  });
  form.querySelectorAll('[data-channel-panel]').forEach(panel => {
      panel.hidden = panel.dataset.channelPanel !== key;
  });
     });
        });

        const preview = form.querySelector('[data-utm-preview]');
        const shortPreview = form.querySelector('[data-short-preview]');
 const render = () => {
     const target = field('target_url').value.trim() || '/';
     let url;
     try {
         url = new URL(target, base);
     } catch (_) {
         preview.textContent = 'Destination invalide';
         return;
     }
     ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(key => {
  const value = field(key).value.trim();
  if (value) url.searchParams.set(key, value);
     });
     preview.textContent = target.startsWith('/') ? url.pathname + url.search + url.hash : url.toString();
     shortPreview.textContent = base + '/go/' + (field('slug').value || '…');
 };

 field('name').addEventListener('input', () => {
     if (!touched.slug) field('slug').value = slugify(field('name').value);
     if (!touched.utm_campaign) field('utm_campaign').value = field('slug').value;
     render();
        });
        field('slug').addEventListener('input', () => {
     touched.slug = true;
     if (!touched.utm_campaign) field('utm_campaign').value = slugify(field('slug').value);
     render();
        });
        field('utm_campaign').addEventListener('input', () => { touched.utm_campaign = true; });

 form.querySelectorAll('[data-utm-preset]').forEach(button => {
     button.addEventListener('click', () => {
  const presetSource = button.dataset.source || '';
         field('utm_source').value = presetSource;
  if (!field('name').value.trim() && button.dataset.name) {
      field('name').value = button.dataset.name;
      field('name').dispatchEvent(new Event('input', { bubbles: true }));
         }
         if (!presetSource) {
      field('utm_source').placeholder = 'Nom du site ou du support (ex. mastodon)';
      setTimeout(() => field('utm_source').focus(), 0);
  }
         field('utm_medium').value = button.dataset.medium;
         if (!field('utm_campaign').value) field('utm_campaign').value = slugify(field('slug').value || field('name').value);
         form.querySelectorAll('[data-utm-preset]').forEach(b => b.classList.toggle('is-active', b === button));
  render();
     });
 });
 form.querySelectorAll('input, select').forEach(input => input.addEventListener('input', render));
        render();
    }

    function initQr(scope = document) {
 scope.querySelectorAll('[data-qr-png]').forEach(button => {
     button.addEventListener('click', () => {
  const svg = document.querySelector(button.dataset.qrPng + ' svg');
  if (!svg) return;
  const size = 1024;
  const source = new XMLSerializer().serializeToString(svg);
  const image = new Image();
         image.onload = () => {
      const canvas = document.createElement('canvas');
      canvas.width = canvas.height = size;
      const context = canvas.getContext('2d');
      context.imageSmoothingEnabled = false;
      context.drawImage(image, 0, 0, size, size);
      const link = document.createElement('a');
      link.download = button.dataset.filename || 'qr-code.png';
      link.href = canvas.toDataURL('image/png');
      link.click();
         };
         image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(source);
     });
        });
    }

    function initInfoTips() {
        let tip = null;
 let owner = null;

        const ensure = () => {
     if (tip) return tip;
     tip = document.createElement('div');
     tip.className = 'an-tip';
     tip.id = 'an-tip';
     tip.setAttribute('role', 'tooltip');
     document.body.appendChild(tip);
     return tip;
 };

 const hide = () => {
     if (tip) tip.classList.remove('is-visible');
     if (owner) owner.removeAttribute('aria-describedby');
            owner = null;
 };

 const show = info => {
     const source = info.querySelector('.an-info-pop');
     if (!source) return;
     const node = ensure();
     node.innerHTML = source.innerHTML;
     node.style.visibility = 'hidden';
     node.classList.add('is-visible');
     const margin = 10;
     const footer = 66;
     const rect = info.getBoundingClientRect();
     const width = node.offsetWidth;
     const height = node.offsetHeight;
            const left = Math.min(Math.max(margin, rect.left + rect.width / 2 - width / 2), window.innerWidth - width - margin);
     let top = rect.bottom + 10;
     if (top + height > window.innerHeight - footer) {
         top = Math.max(margin, rect.top - height - 10);
     }
     node.style.left = left + 'px';
     node.style.top = top + 'px';
     node.style.visibility = '';
            owner = info;
     info.setAttribute('aria-describedby', 'an-tip');
 };

 const find = event => (event.target && event.target.closest ? event.target.closest('.an-info') : null);

        document.addEventListener('mouseover', event => {
     const info = find(event);
     if (info && info !== owner) show(info);
 });
        document.addEventListener('mouseout', event => {
     const info = find(event);
     if (info && !info.contains(event.relatedTarget)) hide();
        });
        document.addEventListener('focusin', event => {
     const info = find(event);
            if (info) show(info);
        });
 document.addEventListener('focusout', event => {
     if (find(event)) hide();
        });
        document.addEventListener('click', event => {
     const info = find(event);
     if (info) show(info);
     else hide();
        });
        document.addEventListener('keydown', event => {
     if (event.key === 'Escape') hide();
        });
        window.addEventListener('scroll', hide, { passive: true });
        window.addEventListener('resize', hide);
    }

    function initCustomRange() {
        document.addEventListener('click', event => {
     const toggle = event.target.closest ? event.target.closest('[data-custom-range-toggle]') : null;
     const panel = document.getElementById('custom-range');
     if (!toggle || !panel) return;
     event.preventDefault();
     panel.hidden = !panel.hidden;
     if (!panel.hidden) panel.querySelector('input[type="date"]')?.focus();
 });
 document.addEventListener('change', event => {
     const field = event.target.closest ? event.target.closest('[data-autosubmit]') : null;
            if (field && field.form && !field.closest('[data-dynamic-root]')) field.form.submit();
        });
    }

    function initLazy(scope = document, isStale = () => false) {
        const nodes = Array.from(scope.querySelectorAll('[data-lazy]'));
        if (!nodes.length) return;

        const load = async node => {
     if (!node.isConnected || isStale()) return;
            const skeleton = node.innerHTML;
     node.setAttribute('aria-busy', 'true');
     try {
  const response = await fetch(node.dataset.lazy, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
  if (!node.isConnected || isStale()) return;
  if (response.redirected || response.status === 401 || response.status === 403) {
      location.reload();
      return;
         }
         if (!response.ok) throw new Error('HTTP ' + response.status);
         const html = await response.text();
         if (!node.isConnected || isStale()) return;
  node.innerHTML = html;
         node.classList.add('is-loaded');
  initDashboard(node);
         initSimpleLines(node);
  initCopy(node);
         initQr(node);
     } catch (_) {
  if (!node.isConnected || isStale()) return;
         node.innerHTML = '<div class="admin-card an-card an-lazy-error" role="alert"><p class="an-empty">Impossible de charger ces statistiques.</p>'
      + '<p style="text-align:center"><button type="button" class="btn btn-outline sm" data-lazy-retry><i class="fas fa-rotate" aria-hidden="true"></i> Réessayer</button></p></div>';
  node.querySelector('[data-lazy-retry]').addEventListener('click', () => {
      node.innerHTML = skeleton;
      load(node);
         });
     } finally {
  node.removeAttribute('aria-busy');
     }
        };

 const run = async () => {
     const [first, ...rest] = nodes;
     await load(first);
     let next = 0;
     const worker = async () => {
  while (next < rest.length && !isStale()) {
      await load(rest[next++]);
  }
     };
     await Promise.all([worker(), worker(), worker()]);
        };
 requestAnimationFrame(() => setTimeout(run, 40));
    }

    function initDynamicRoot() {
        const root = document.querySelector('[data-dynamic-root]');
        if (!root) return;

        let token = 0;
 let current = location.pathname + location.search;

        const sameView = href => {
     try {
         const url = new URL(href, location.href);
  return url.origin === location.origin && url.pathname === location.pathname;
     } catch (_) {
         return false;
     }
 };

 const cleanUrl = href => {
     const url = new URL(href, location.href);
     url.searchParams.delete('refresh');
     url.searchParams.delete('refreshed');
     return url.pathname + url.search;
        };

        const navigate = async (href, push = true) => {
     const mine = ++token;
     root.classList.add('is-refreshing');
     root.setAttribute('aria-busy', 'true');
     try {
         const response = await fetch(href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
         if (!response.ok) throw new Error('HTTP ' + response.status);
         const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
         const fresh = doc.querySelector('[data-dynamic-root]');
  if (!fresh) throw new Error('missing root');
  if (mine !== token) return;
         root.innerHTML = fresh.innerHTML;
         current = cleanUrl(href);
  if (push) history.pushState({ dynamic: true }, '', current);
  else if (location.search.includes('refresh=')) history.replaceState({ dynamic: true }, '', current);
  initLazy(root, () => mine !== token);
     } catch (_) {
         if (mine === token) location.href = href;
     } finally {
  if (mine === token) {
      root.classList.remove('is-refreshing');
      root.removeAttribute('aria-busy');
         }
     }
        };

        const formUrl = form => {
            const params = new URLSearchParams();
     new FormData(form).forEach((value, key) => {
  if (typeof value === 'string') params.set(key, value);
     });
     ['campaign', 'source', 'device', 'country', 'page'].forEach(key => {
  const value = params.get(key);
  if (value === '' || value === '0') params.delete(key);
            });
     const action = new URL(form.getAttribute('action') || location.pathname, location.href);
            return action.pathname + (params.toString() ? '?' + params.toString() : '');
 };

 root.addEventListener('change', event => {
     const field = event.target.closest ? event.target.closest('[data-autosubmit]') : null;
     if (field && field.form) navigate(formUrl(field.form));
        });

        root.addEventListener('submit', event => {
            const form = event.target;
     if (String(form.method || 'get').toLowerCase() !== 'get') return;
            event.preventDefault();
     navigate(formUrl(form));
 });

 root.addEventListener('click', event => {
     const link = event.target.closest ? event.target.closest('a[href]') : null;
     if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (link.target || link.hasAttribute('download') || link.hasAttribute('data-custom-range-toggle')) return;
     const href = link.getAttribute('href');
     if (!href || href.startsWith('#') || !sameView(href)) return;
     event.preventDefault();
     navigate(href);
 });

        window.addEventListener('popstate', () => {
     if (location.pathname + location.search !== current) navigate(location.href, false);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initInfoTips();
 initCustomRange();
 initCopy();
 initDashboard();
        initSimpleLines();
        initUtmBuilder();
        initQr();
        initDynamicRoot();
        initLazy();
    });
})();
