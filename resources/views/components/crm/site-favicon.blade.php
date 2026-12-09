@props([
    'url' => '',
    'name' => 'Site',
])

@php
    $rawUrl = trim((string) $url);
    if ($rawUrl !== '' && !preg_match('#^https?://#i', $rawUrl)) {
        $rawUrl = 'https://' . $rawUrl;
    }
    $host = $rawUrl !== '' ? (string) (parse_url($rawUrl, PHP_URL_HOST) ?: '') : '';
    $host = preg_replace('/^www\./i', '', $host);

    $cleanName = trim(preg_replace('/\s+/', ' ', (string) $name));
    $words = $cleanName !== '' ? explode(' ', $cleanName) : [];
    $initials = count($words) >= 2
        ? mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
        : mb_strtoupper(mb_substr($cleanName !== '' ? $cleanName : 'WS', 0, 2));
@endphp

<div {{ $attributes->merge(['class' => 'w-8 h-8 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-center shrink-0 overflow-hidden']) }}>
    @if ($host !== '')
        <img src="https://www.google.com/s2/favicons?domain={{ urlencode($host) }}&sz=64"
             alt=""
             width="20"
             height="20"
             loading="lazy"
             decoding="async"
             referrerpolicy="no-referrer"
             onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.style.display='flex'; }"
             class="w-5 h-5 object-contain rounded-sm" />
        <span style="display: none;" class="w-full h-full items-center justify-center text-[10px] font-extrabold text-[#135266] dark:text-slate-300 uppercase">{{ $initials }}</span>
    @else
        <span class="w-full h-full flex items-center justify-center text-[10px] font-extrabold text-[#135266] dark:text-slate-300 uppercase">{{ $initials }}</span>
    @endif
</div>
