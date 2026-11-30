@extends('layouts.app')
@section('title', 'News')
@section('heading', 'News')

@section('content')
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-navy via-midnight to-ocean p-6 text-white shadow-lg md:p-8">
    <div class="relative z-10 max-w-2xl">
        <div class="flex items-center gap-2 text-sm font-medium text-aqua"><span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-aqua opacity-75"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-aqua"></span></span>Auto-updating headlines</div>
        <h2 class="mt-1 text-2xl font-bold md:text-3xl">What's happening in the world</h2>
        <p class="mt-1 text-sm text-slate-300">Search any topic or browse categories. Headlines refresh automatically every 5 minutes.</p>
        <form id="newsForm" class="mt-5 flex flex-wrap gap-2">
            <div class="flex min-w-[240px] flex-1 items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-3 focus-within:border-aqua">
                <i data-lucide="search" class="h-4 w-4 text-slate-300"></i>
                <input id="nQ" value="{{ $q }}" maxlength="100" placeholder="Search news: port congestion, rupiah, tech, football..." class="w-full bg-transparent py-3 text-sm text-white placeholder-slate-300 focus:outline-none">
            </div>
            <select id="nRegion" class="rounded-xl border border-white/20 bg-white/10 px-3 py-3 text-sm text-white">
                @foreach ($regions as $key => $r)<option value="{{ $key }}" @selected($region === $key)>{{ $r['label'] }}</option>@endforeach
            </select>
            <button class="rounded-xl bg-aqua px-6 py-3 text-sm font-semibold text-navy transition hover:brightness-110">Search</button>
        </form>
    </div>
</section>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div id="topics" class="flex flex-wrap gap-2">
        @foreach ($topics as $key => $label)
            <button type="button" data-topic="{{ $key }}" class="topic rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:border-ocean/50 {{ $topic === $key && $q === '' ? '!border-transparent !bg-ocean !text-white shadow' : '' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="flex items-center gap-3 text-xs text-slate-500">
        <span id="updated">Loading...</span>
        <button type="button" id="refresh" class="flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-slate-600 hover:bg-mist"><i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i>Refresh</button>
    </div>
</div>

<div id="newsGrid" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"></div>
<p class="text-xs text-slate-500">Headlines and thumbnails come from public Bing News / Google News RSS feeds. Each story opens the publisher's own website; headlines and images belong to their respective publishers.</p>
@endsection

@push('scripts')
<script src="{{ asset('js/cargo-news.js') }}"></script>
<script>
(() => {
    const $ = id => document.getElementById(id);
    let topic = {{ \Illuminate\Support\Js::from($topic) }};
    const paint = () => document.querySelectorAll('.topic').forEach(b => {
        const on = b.dataset.topic === topic && $('nQ').value.trim() === '';
        ['!border-transparent', '!bg-ocean', '!text-white', 'shadow'].forEach(c => b.classList.toggle(c, on));
    });
    const ctl = CargoNews.mount({
        root: $('newsGrid'), url: {{ \Illuminate\Support\Js::from(route('news.feed')) }}, limit: 24,
        params: () => ({ q: $('nQ').value.trim(), topic, region: $('nRegion').value }),
        onUpdate: i => { $('updated').textContent = i.ok ? 'Updated ' + new Date(i.fetchedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' · ' + i.count + ' stories' + (i.provider ? ' · via ' + i.provider : '') : 'Update failed'; },
    });
    const sync = () => { const u = new URL(location); ['q', 'topic', 'region'].forEach(k => u.searchParams.delete(k)); if ($('nQ').value.trim()) u.searchParams.set('q', $('nQ').value.trim()); else u.searchParams.set('topic', topic); u.searchParams.set('region', $('nRegion').value); history.replaceState(null, '', u); };
    $('newsForm').addEventListener('submit', e => { e.preventDefault(); paint(); sync(); ctl.reload(); });
    $('nRegion').addEventListener('change', () => { sync(); ctl.reload(); });
    $('refresh').addEventListener('click', () => { ctl.reload(); toast('Refreshing news...', 'info'); });
    document.querySelectorAll('.topic').forEach(b => b.addEventListener('click', () => { topic = b.dataset.topic; $('nQ').value = ''; paint(); sync(); ctl.reload(); }));
})();
</script>
@endpush
