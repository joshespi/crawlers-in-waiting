@php
    $platforms = array_filter([
        'Apple Podcasts' => config('listen.apple'),
        'Spotify'        => config('listen.spotify'),
        'YouTube'        => config('listen.youtube'),
    ]);
@endphp
<div class="flex flex-wrap gap-2 {{ $class ?? '' }}">
    @foreach($platforms as $label => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener"
           class="border border-amber-800/60 hover:border-amber-500 bg-amber-900/20 hover:bg-amber-900/40 text-amber-300 text-xs font-bold tracking-wide px-3 py-2 rounded transition-colors">
            {{ $label }}
        </a>
    @endforeach
    <a href="{{ route('rss') }}"
       class="border border-stone-700 hover:border-amber-700 text-stone-400 hover:text-amber-300 text-xs font-bold tracking-wide px-3 py-2 rounded transition-colors">
        RSS
    </a>
</div>
