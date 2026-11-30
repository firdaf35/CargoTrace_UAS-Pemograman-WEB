@props(['code'])
@php $cc = \App\Services\CurrencyService::FLAGS[$code] ?? null; @endphp
@if ($cc)<img src="https://flagcdn.com/w80/{{ $cc }}.png" alt="{{ $code }} flag" loading="lazy" {{ $attributes->merge(['class' => 'h-5 w-7 shrink-0 rounded-sm object-cover shadow']) }} onerror="this.style.display='none'">@endif
