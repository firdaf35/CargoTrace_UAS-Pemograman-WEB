<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui'] }, colors: { navy: '#0B1628', midnight: '#14243B', ocean: '#176B87', aqua: '#29C7D8', mist: '#F7F9FC',
        sky: { 50: '#eefbfd', 100: '#d2f3f7', 200: '#a6e6ee', 300: '#6dd5e2', 400: '#29C7D8', 500: '#1fa9bb', 600: '#176B87', 700: '#135a73', 800: '#0f4a5e', 900: '#0B1628' } } } } };</script>
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.441.0/dist/umd/lucide.min.js"></script>
    @include('partials.theme-dark')
    @php $photo = file_exists(public_path('images/login-bg.jpg')); @endphp
    <style>
        @keyframes rise { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
        @keyframes blob { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(40px,-30px) scale(1.12); } }
        @keyframes blink { 50% { opacity: 0; } }
        @keyframes ripple { to { transform: scale(4); opacity: 0; } }
        .rise { animation: rise .7s ease both; }
        .blob { animation: blob 14s ease-in-out infinite; }
        .caret { animation: blink 1s steps(1) infinite; }
        .ripple-fx { position: absolute; border-radius: 9999px; background: rgba(255,255,255,.45); width: 20px; height: 20px; margin: -10px 0 0 -10px; transform: scale(0); animation: ripple .6s ease-out; pointer-events: none; }
        #card { transition: transform .15s ease-out; transform-style: preserve-3d; }
        #stage { @if ($photo) background-image: url('{{ asset('images/login-bg.jpg') }}'); background-size: cover; background-position: center; @endif }
        .mode-btn.active { background: linear-gradient(90deg, #176B87, #29C7D8); color: #fff; border-color: transparent; box-shadow: 0 8px 22px -8px rgba(41,199,216,.7); }
        @media (prefers-reduced-motion: reduce) { .blob, .rise { animation: none; } }
    </style>
</head>
<body class="font-sans antialiased">
<div id="stage" data-mode="all" class="relative min-h-screen overflow-hidden bg-navy">
    <div class="absolute inset-0 bg-gradient-to-br from-navy/95 via-midnight/90 to-ocean/60"></div>
    <div class="blob absolute -left-32 -top-32 h-[28rem] w-[28rem] rounded-full bg-aqua/15 blur-3xl"></div>
    <div class="blob absolute -bottom-40 right-0 h-[30rem] w-[30rem] rounded-full bg-ocean/30 blur-3xl" style="animation-delay:-6s"></div>
    <canvas id="net" class="absolute inset-0 z-0 h-full w-full"></canvas>
    <div id="glow" class="pointer-events-none absolute z-0 h-[420px] w-[420px] -translate-x-1/2 -translate-y-1/2 rounded-full opacity-0 transition-opacity duration-500" style="background: radial-gradient(circle, rgba(41,199,216,.18), transparent 65%)"></div>
    <div id="art" class="pointer-events-none absolute inset-x-0 bottom-0 z-[1] transition-transform duration-200 ease-out"><x-logistics-art class="w-full opacity-90" /></div>

    <div class="relative z-10 mx-auto grid min-h-screen max-w-6xl items-center gap-10 px-5 py-10 lg:grid-cols-2">
        <div class="rise hidden text-white lg:block">
            <div class="mb-8 flex items-center gap-3">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-aqua to-ocean shadow-xl shadow-aqua/30"><i data-lucide="ship" class="h-8 w-8"></i></span>
                <span class="text-4xl font-bold tracking-tight">CargoTrace</span>
            </div>
            <h2 class="min-h-[8.5rem] max-w-lg text-4xl font-bold leading-tight"><span id="typed"></span><span class="caret text-aqua">|</span></h2>
            <p id="modeText" class="mt-2 min-h-[3.5rem] max-w-md text-slate-300 transition-opacity duration-300">Track sea, air and land freight and monitor delays and exceptions from a single platform.</p>
            <div id="modeTabs" class="mt-6 flex flex-wrap gap-2">
                @foreach ([['sea', 'Sea freight', 'ship'], ['air', 'Air freight', 'plane'], ['land', 'Land freight', 'truck']] as [$m, $t, $i])
                    <button type="button" data-mode="{{ $m }}" class="mode-btn flex items-center gap-2 rounded-full border border-white/20 bg-white/5 px-4 py-2 text-sm font-medium text-slate-200 transition hover:border-aqua/60 hover:bg-white/10"><i data-lucide="{{ $i }}" class="h-4 w-4"></i>{{ $t }}</button>
                @endforeach
            </div>
            <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-300">
                <span class="flex items-center gap-2"><i data-lucide="map-pin" class="h-4 w-4 text-aqua"></i>World tracking map</span>
                <span class="flex items-center gap-2"><i data-lucide="timer" class="h-4 w-4 text-aqua"></i>Delay detection</span>
                <span class="flex items-center gap-2"><i data-lucide="newspaper" class="h-4 w-4 text-aqua"></i>Live news</span>
            </div>
        </div>

        <div class="rise mx-auto w-full max-w-md" style="animation-delay:.12s; perspective: 1000px">
            <div class="mb-6 flex items-center justify-center gap-3 text-white lg:hidden">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-aqua to-ocean"><i data-lucide="ship"></i></span>
                <span class="text-3xl font-bold">CargoTrace</span>
            </div>
            <div id="card" class="relative overflow-hidden rounded-3xl border border-white/15 bg-white/95 p-8 shadow-2xl shadow-black/40">
                <div id="glare" class="pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300"></div>
                <div class="relative">@yield('content')</div>
            </div>
            <p class="mt-4 text-center text-xs text-slate-400">© {{ date('Y') }} CargoTrace · Web Programming 2 UAS</p>
        </div>
    </div>
</div>

<script>
(() => {
    const $ = s => document.querySelector(s);
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const stage = $('#stage'), mouse = { x: -999, y: -999 };

    // --- typed tagline
    const tagline = 'Connecting Global Trade, One Shipment at a Time.';
    const typed = $('#typed');
    if (typed) { if (reduce) typed.textContent = tagline; else { let i = 0; const t = setInterval(() => { typed.textContent = tagline.slice(0, ++i); if (i >= tagline.length) clearInterval(t); }, 38); } }

    // --- transport mode tabs (auto-rotate until the visitor clicks)
    const texts = {
        all: 'Track sea, air and land freight and monitor delays and exceptions from a single platform.',
        sea: 'Follow vessels and containers from port to port, with every stage of the journey recorded.',
        air: 'Keep cargo flights in view from the departure airport to final delivery.',
        land: 'Track trucks and road freight across cities and borders.',
    };
    const modes = ['sea', 'air', 'land']; let current = -1, auto = null;
    const setMode = m => {
        stage.dataset.mode = m;
        document.querySelectorAll('.mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === m));
        const p = $('#modeText'); if (p) { p.style.opacity = 0; setTimeout(() => { p.textContent = texts[m]; p.style.opacity = 1; }, 220); }
    };
    document.querySelectorAll('.mode-btn').forEach(b => b.addEventListener('click', () => {
        clearInterval(auto); const m = b.dataset.mode; if (stage.dataset.mode === m) { stage.dataset.mode = 'all'; b.classList.remove('active'); $('#modeText').textContent = texts.all; return; } setMode(m);
    }));
    if (!reduce && $('#modeTabs')) auto = setInterval(() => { current = (current + 1) % modes.length; setMode(modes[current]); }, 5500);

    // --- particle network (reacts to the cursor)
    const cv = $('#net'), ctx = cv.getContext('2d'); let W, H, pts = [];
    const size = () => { W = cv.width = innerWidth; H = cv.height = innerHeight; const n = Math.min(90, Math.floor(W * H / 16000)); pts = Array.from({ length: n }, () => ({ x: Math.random() * W, y: Math.random() * H, vx: (Math.random() - .5) * .35, vy: (Math.random() - .5) * .35 })); };
    size(); addEventListener('resize', size);
    const draw = () => {
        ctx.clearRect(0, 0, W, H);
        for (const p of pts) {
            if (!reduce) { p.x += p.vx; p.y += p.vy; if (p.x < 0 || p.x > W) p.vx *= -1; if (p.y < 0 || p.y > H) p.vy *= -1; }
            ctx.fillStyle = 'rgba(127,230,240,.7)'; ctx.beginPath(); ctx.arc(p.x, p.y, 1.6, 0, 6.283); ctx.fill();
        }
        for (let i = 0; i < pts.length; i++) {
            for (let j = i + 1; j < pts.length; j++) {
                const d = Math.hypot(pts[i].x - pts[j].x, pts[i].y - pts[j].y);
                if (d < 120) { ctx.strokeStyle = `rgba(41,199,216,${(1 - d / 120) * .22})`; ctx.beginPath(); ctx.moveTo(pts[i].x, pts[i].y); ctx.lineTo(pts[j].x, pts[j].y); ctx.stroke(); }
            }
            const dm = Math.hypot(pts[i].x - mouse.x, pts[i].y - mouse.y);
            if (dm < 170) { ctx.strokeStyle = `rgba(41,199,216,${(1 - dm / 170) * .6})`; ctx.beginPath(); ctx.moveTo(pts[i].x, pts[i].y); ctx.lineTo(mouse.x, mouse.y); ctx.stroke(); }
        }
        if (!document.hidden) requestAnimationFrame(draw); else setTimeout(() => requestAnimationFrame(draw), 400);
    };
    draw();

    // --- cursor glow, parallax, card tilt
    const glow = $('#glow'), art = $('#art'), card = $('#card'), glare = $('#glare');
    if (!reduce) {
        addEventListener('mousemove', e => {
            mouse.x = e.clientX; mouse.y = e.clientY;
            glow.style.opacity = 1; glow.style.left = e.clientX + 'px'; glow.style.top = e.clientY + 'px';
            art.style.transform = `translate(${(e.clientX / innerWidth - .5) * -26}px, ${(e.clientY / innerHeight - .5) * -12}px)`;
        });
        addEventListener('mouseleave', () => { mouse.x = mouse.y = -999; glow.style.opacity = 0; });
        card.addEventListener('mousemove', e => {
            const r = card.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
            card.style.transform = `rotateY(${x * 7}deg) rotateX(${-y * 6}deg)`;
            glare.style.opacity = 1; glare.style.background = `radial-gradient(380px circle at ${(x + .5) * 100}% ${(y + .5) * 100}%, rgba(255,255,255,.12), transparent 60%)`;
        });
        card.addEventListener('mouseleave', () => { card.style.transform = ''; glare.style.opacity = 0; });
    }

    // --- button ripple
    document.addEventListener('click', e => {
        const b = e.target.closest('.ripple'); if (!b) return;
        const r = b.getBoundingClientRect(), s = document.createElement('span'); s.className = 'ripple-fx';
        s.style.left = (e.clientX - r.left) + 'px'; s.style.top = (e.clientY - r.top) + 'px'; b.appendChild(s); setTimeout(() => s.remove(), 650);
    });

    lucide.createIcons();
})();
</script>
@stack('scripts')
</body>
</html>
