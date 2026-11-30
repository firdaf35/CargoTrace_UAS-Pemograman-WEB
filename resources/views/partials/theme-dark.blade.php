{{-- Dark "glass" theme. Everything is scoped to [data-theme="dark"], so removing the attribute restores the light theme. --}}
<style>
    html[data-theme="light"] body { background: #F7F9FC; }
    [data-theme="dark"] body {
        color: #dbe7f3;
        background-color: #060d1a;
        background-image:
            radial-gradient(900px 520px at 88% -8%, rgba(41,199,216,.16), transparent 60%),
            radial-gradient(820px 620px at -8% 18%, rgba(23,107,135,.26), transparent 60%),
            radial-gradient(760px 520px at 55% 112%, rgba(41,199,216,.09), transparent 60%);
        background-attachment: fixed;
    }
    [data-theme="dark"] * { scrollbar-color: #2a4466 transparent; scrollbar-width: thin; }

    /* surfaces */
    [data-theme="dark"] .bg-white { background-color: rgba(20,36,59,.62); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); border-color: rgba(255,255,255,.09);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.06), 0 12px 32px -14px rgba(0,0,0,.55); }
    [data-theme="dark"] .bg-white\/70 { background-color: rgba(11,22,40,.55); }
    [data-theme="dark"] .bg-white\/85 { background-color: rgba(8,16,30,.72); -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px); }
    [data-theme="dark"] .bg-white\/90 { background-color: rgba(11,22,40,.78); }
    [data-theme="dark"] .bg-white\/95 { background-color: rgba(11,22,40,.62); -webkit-backdrop-filter: blur(22px); backdrop-filter: blur(22px); }
    [data-theme="dark"] input.bg-white, [data-theme="dark"] select.bg-white, [data-theme="dark"] textarea.bg-white,
    [data-theme="dark"] input.bg-transparent { box-shadow: none; -webkit-backdrop-filter: none; backdrop-filter: none; background-color: rgba(255,255,255,.05); }
    [data-theme="dark"] .bg-mist { background-color: rgba(255,255,255,.05); }
    [data-theme="dark"] .hover\:bg-mist:hover, [data-theme="dark"] .hover\:bg-mist\/70:hover { background-color: rgba(255,255,255,.07); }
    [data-theme="dark"] .bg-slate-50 { background-color: rgba(255,255,255,.04); }
    [data-theme="dark"] .bg-slate-100 { background-color: rgba(255,255,255,.07); }
    [data-theme="dark"] .bg-slate-200 { background-color: rgba(255,255,255,.12); }
    [data-theme="dark"] .bg-slate-300 { background-color: rgba(255,255,255,.2); }
    [data-theme="dark"] .hover\:bg-slate-50:hover, [data-theme="dark"] .hover\:bg-slate-100:hover, [data-theme="dark"] .hover\:bg-slate-200:hover { background-color: rgba(255,255,255,.09); }

    /* tinted chips / alerts */
    [data-theme="dark"] .bg-sky-50 { background-color: rgba(41,199,216,.10); }
    [data-theme="dark"] .bg-sky-100 { background-color: rgba(41,199,216,.17); }
    [data-theme="dark"] .hover\:bg-sky-50:hover, [data-theme="dark"] .hover\:bg-sky-100:hover { background-color: rgba(41,199,216,.16); }
    [data-theme="dark"] .bg-emerald-50 { background-color: rgba(16,185,129,.13); }
    [data-theme="dark"] .bg-red-50 { background-color: rgba(239,68,68,.13); }
    [data-theme="dark"] .bg-red-100 { background-color: rgba(239,68,68,.2); }
    [data-theme="dark"] .hover\:bg-red-50:hover { background-color: rgba(239,68,68,.16); }
    [data-theme="dark"] .bg-amber-100 { background-color: rgba(245,158,11,.2); }
    [data-theme="dark"] .bg-indigo-100 { background-color: rgba(99,102,241,.22); }

    /* borders */
    [data-theme="dark"] .border-slate-50, [data-theme="dark"] .border-slate-100, [data-theme="dark"] .border-slate-200,
    [data-theme="dark"] .border-slate-200\/70, [data-theme="dark"] .border-slate-300 { border-color: rgba(255,255,255,.1); }
    [data-theme="dark"] .border-emerald-200, [data-theme="dark"] .border-emerald-300 { border-color: rgba(16,185,129,.35); }
    [data-theme="dark"] .border-sky-200 { border-color: rgba(41,199,216,.35); }
    [data-theme="dark"] .divide-slate-100 > :not([hidden]) ~ :not([hidden]) { border-color: rgba(255,255,255,.07); }

    /* text */
    [data-theme="dark"] .text-navy { color: #eaf3fb; }
    [data-theme="dark"] .text-slate-900, [data-theme="dark"] .text-slate-800 { color: #e6eef7; }
    [data-theme="dark"] .text-slate-700 { color: #cbd9e8; }
    [data-theme="dark"] .text-slate-600 { color: #b4c6d9; }
    [data-theme="dark"] .text-slate-500 { color: #8fa6bd; }
    [data-theme="dark"] .text-slate-400 { color: #7a90a8; }
    [data-theme="dark"] .text-ocean { color: #29C7D8; }
    [data-theme="dark"] .hover\:text-ocean:hover { color: #7fe6f0; }
    [data-theme="dark"] .text-sky-700 { color: #7fdfea; }
    [data-theme="dark"] .text-sky-900 { color: #bdf0f6; }
    [data-theme="dark"] .text-indigo-700 { color: #a5b4fc; }
    [data-theme="dark"] .text-amber-700 { color: #fcd34d; }
    [data-theme="dark"] .text-emerald-800, [data-theme="dark"] .text-emerald-900 { color: #6ee7b7; }
    [data-theme="dark"] .text-red-600, [data-theme="dark"] .text-red-700 { color: #fca5a5; }
    [data-theme="dark"] .text-red-800, [data-theme="dark"] .text-red-900 { color: #fecaca; }

    /* form controls */
    [data-theme="dark"] input, [data-theme="dark"] select, [data-theme="dark"] textarea { color: #e6eef7; color-scheme: dark; }
    [data-theme="dark"] input::placeholder, [data-theme="dark"] textarea::placeholder { color: #7a90a8; }
    [data-theme="dark"] select option { background: #14243B; color: #e6eef7; }
    [data-theme="dark"] input:disabled { color: #8fa6bd; }

    /* skeleton + progress */
    [data-theme="dark"] .skeleton { background: linear-gradient(90deg, rgba(255,255,255,.05) 25%, rgba(255,255,255,.12) 37%, rgba(255,255,255,.05) 63%); background-size: 400% 100%; }

    /* maps: OpenStreetMap tiles are inverted into a dark basemap (attribution stays) */
    [data-theme="dark"] .leaflet-container { background: #0b1628; }
    [data-theme="dark"] .leaflet-tile-pane { filter: invert(1) hue-rotate(180deg) brightness(.92) contrast(.88) saturate(.75); }
    [data-theme="dark"] .leaflet-popup-content-wrapper, [data-theme="dark"] .leaflet-popup-tip { background: #14243B; color: #e6eef7; }
    [data-theme="dark"] .leaflet-bar a, [data-theme="dark"] .leaflet-bar a:hover { background: #14243B !important; color: #e6eef7 !important; border-color: #2a4466 !important; }
    [data-theme="dark"] .leaflet-control-attribution { background: rgba(8,16,30,.75) !important; color: #8fa6bd !important; }
    [data-theme="dark"] .leaflet-control-attribution a { color: #29C7D8 !important; }

    /* pagination (Laravel default view) */
    [data-theme="dark"] nav[role="navigation"] a, [data-theme="dark"] nav[role="navigation"] span[aria-current] > span, [data-theme="dark"] nav[role="navigation"] span[aria-disabled] > span {
        background-color: rgba(255,255,255,.06) !important; border-color: rgba(255,255,255,.12) !important; color: #cbd9e8 !important; }
    [data-theme="dark"] nav[role="navigation"] p { color: #8fa6bd !important; }
</style>
