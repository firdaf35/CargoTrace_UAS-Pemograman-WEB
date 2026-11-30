/* CargoNews: renders headlines (with thumbnails) from /news/feed and refreshes them automatically. */
window.CargoNews = (function () {
    const rtf = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
    const ago = iso => {
        if (!iso) return '';
        const s = (Date.now() - new Date(iso).getTime()) / 1000;
        if (s < 3600) return rtf.format(-Math.max(1, Math.round(s / 60)), 'minute');
        if (s < 86400) return rtf.format(-Math.round(s / 3600), 'hour');
        return rtf.format(-Math.round(s / 86400), 'day');
    };
    const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };
    const safeUrl = u => /^https?:\/\//i.test(u) ? u : '#';

    function skeleton(root, compact, n) {
        root.replaceChildren();
        for (let i = 0; i < n; i++) root.appendChild(el('div', 'skeleton ' + (compact ? 'h-20' : 'h-72') + ' rounded-2xl'));
    }

    /* Thumbnail with a branded placeholder (shown when there is no image or it fails to load). */
    function thumb(n, cls) {
        const box = el('div', cls + ' relative overflow-hidden bg-gradient-to-br from-ocean to-navy');
        const ph = el('div', 'absolute inset-0 flex items-center justify-center text-3xl font-bold text-white/60', (n.source || '?').trim().charAt(0).toUpperCase());
        box.appendChild(ph);
        if (n.image && /^https:\/\//i.test(n.image)) {
            const img = el('img', 'absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105');
            img.loading = 'lazy'; img.referrerPolicy = 'no-referrer'; img.alt = '';
            img.onload = () => ph.remove(); img.onerror = () => img.remove(); img.src = n.image;
            box.appendChild(img);
        }
        return box;
    }

    function render(root, items, compact) {
        root.replaceChildren();
        if (!items.length) {
            const d = el('div', 'col-span-full py-10 text-center text-sm text-slate-500'); d.append(el('div', 'mb-2 text-3xl', '📰'), document.createTextNode('No news found for this search.')); root.appendChild(d); return;
        }
        items.forEach(n => {
            const a = el('a', compact
                ? 'group flex items-center gap-3 rounded-xl border border-slate-100 bg-mist p-2 transition hover:border-ocean/40 hover:bg-sky-50'
                : 'group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white transition hover:-translate-y-1 hover:border-ocean/40 hover:shadow-xl');
            a.href = safeUrl(n.url); a.target = '_blank'; a.rel = 'noopener noreferrer';
            const text = el('div', compact ? 'min-w-0 flex-1' : 'flex flex-1 flex-col justify-between gap-3 p-4');
            const t = el('div', (compact ? 'line-clamp-2 text-sm' : 'line-clamp-3 text-[15px]') + ' font-semibold leading-snug text-navy group-hover:text-ocean', n.title);
            const meta = el('div', 'flex items-center gap-2 text-[11px] text-slate-500' + (compact ? ' mt-1' : ''));
            meta.append(el('span', 'max-w-[60%] truncate rounded-full bg-sky-100 px-2 py-0.5 font-semibold text-sky-700', n.source), el('span', '', ago(n.published_at)));
            text.append(t, meta);
            a.append(thumb(n, compact ? 'h-16 w-20 shrink-0 rounded-lg' : 'aspect-video w-full'), text);
            root.appendChild(a);
        });
    }

    /**
     * mount({ root, url, params: () => ({q, topic, region}), limit, compact, onUpdate(info), refreshMs })
     * Returns { reload }.
     */
    function mount(cfg) {
        const refreshMs = cfg.refreshMs || 300000;
        let seq = 0;
        async function reload(showSkeleton = true) {
            const my = ++seq;
            if (showSkeleton) skeleton(cfg.root, cfg.compact, cfg.compact ? 4 : 9);
            const p = new URLSearchParams(Object.fromEntries(Object.entries(Object.assign({}, cfg.params ? cfg.params() : {}, { limit: cfg.limit || 20 })).filter(([, v]) => v !== '' && v != null)));
            try {
                const r = await fetch(cfg.url + '?' + p, { headers: { Accept: 'application/json' } });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(j.message || 'News unavailable');
                if (my !== seq) return;
                render(cfg.root, j.items, cfg.compact);
                cfg.onUpdate && cfg.onUpdate({ ok: true, fetchedAt: j.fetched_at, count: j.items.length, provider: j.provider });
            } catch (e) {
                if (my !== seq) return;
                cfg.root.replaceChildren();
                const box = el('div', 'col-span-full rounded-2xl border border-red-100 bg-red-50 p-6 text-center text-sm text-red-800');
                box.append(el('div', 'text-2xl', '⚠️'), el('div', 'mt-1 font-semibold', 'Could not load news'), el('div', 'text-xs', e.message));
                const b = el('button', 'mt-3 rounded-lg bg-white px-3 py-1 text-xs text-slate-700 shadow', 'Try again'); b.type = 'button'; b.onclick = () => reload(); box.appendChild(b);
                cfg.root.appendChild(box);
                cfg.onUpdate && cfg.onUpdate({ ok: false });
            }
        }
        setInterval(() => { if (!document.hidden) reload(false); }, refreshMs);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) reload(false); });
        reload();
        return { reload };
    }

    return { mount };
})();
