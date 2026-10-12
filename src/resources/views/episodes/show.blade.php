@extends('layouts.app')

@section('title', $episode->title)
@section('description', $episode->meta_description)
@section('og_type', 'article')
@if($episode->cover_image_url)
    @section('og_image', $episode->cover_image_url)
@endif

@section('content')
@unless($episode->is_live)
<div class="mb-6 px-4 py-3 bg-stone-900 border border-amber-700/50 text-amber-300 text-sm rounded">
    <span class="font-bold tracking-widest">{{ strtoupper($episode->status) }} PREVIEW</span>
    <span class="text-stone-400">
        &mdash; only visible while logged in.
        @if($episode->published_at)
            Goes live {{ $episode->published_local->format('M j, Y \a\t g:i A T') }}.
        @endif
    </span>
    <a href="{{ route('admin.episodes.edit', $episode) }}" class="underline hover:text-amber-200 ml-2">Edit</a>
</div>
@endunless

<div class="mb-6">
    <a href="{{ route('home') }}" class="text-stone-500 hover:text-amber-400 text-sm transition-colors">← All Episodes</a>
</div>

<article>
    <header class="mb-8 flex flex-col sm:flex-row gap-6 items-center sm:items-start">
        <img src="{{ $episode->cover_image_url ?? asset('images/album-400.jpg') }}"
             alt="{{ $episode->title }}" width="400" height="400"
             class="w-44 sm:w-52 aspect-square rounded-xl object-cover ring-1 ring-stone-700 shrink-0">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mb-3">
                <span class="text-xs text-amber-700 font-bold tracking-widest border border-amber-900/50 px-2 py-0.5 rounded">
                    {{ $episode->episode_label }}
                </span>
                @if($episode->published_at)
                    <span class="text-xs text-stone-600">{{ $episode->published_local->format('F j, Y') }}</span>
                @endif
                <span class="text-xs text-stone-600">{{ $episode->duration_formatted }}</span>
            </div>
            <h1 class="text-2xl font-bold text-amber-400 break-words">{{ $episode->title }}</h1>
            <p class="text-stone-400 mt-3 leading-relaxed">{{ $episode->description }}</p>
        </div>
    </header>

    <div class="mb-8">
        <audio controls class="w-full" preload="metadata">
            <source src="{{ $episode->audio_url }}" type="{{ $episode->audio_mime_type }}">
            Your browser doesn't support HTML5 audio.
        </audio>
        @if($episode->youtube_url)
            <p class="mt-3 text-sm">
                <a href="{{ $episode->youtube_url }}" target="_blank" rel="noopener"
                   class="text-amber-500 hover:text-amber-300 transition-colors">▶ Watch on YouTube</a>
            </p>
        @endif
    </div>

    @if($episode->show_notes)
    <section class="border-t border-stone-800 pt-8">
        <h2 class="text-sm font-bold text-stone-400 tracking-widest mb-4">SHOW NOTES</h2>
        <div class="show-notes text-stone-400 leading-relaxed text-sm">{{ $episode->show_notes_html }}</div>
    </section>
    @endif

    @if($previous || $next)
    <nav class="border-t border-stone-800 mt-10 pt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm" aria-label="Episode navigation">
        @foreach([['← PREVIOUS', $previous, ''], ['NEXT →', $next, 'sm:col-start-2 sm:text-right']] as [$label, $target, $extra])
            @if($target)
                <a href="{{ route('episodes.show', $target) }}"
                   class="block border border-stone-800 hover:border-amber-800/60 rounded p-4 transition-colors group {{ $extra }}">
                    <div class="text-xs text-stone-600 tracking-widest mb-1">{{ $label }}</div>
                    <div class="text-stone-300 group-hover:text-amber-300 line-clamp-2 transition-colors">{{ $target->title }}</div>
                </a>
            @endif
        @endforeach
    </nav>
    @endif
</article>
@endsection
