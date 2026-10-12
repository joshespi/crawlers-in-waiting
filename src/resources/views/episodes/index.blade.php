@extends('layouts.app')

@section('description', config('podcast.description') ?: 'A Dungeon Crawler Carl read-along podcast.')

@section('content')
    <section class="flex flex-col sm:flex-row items-center sm:items-start gap-6 mb-10">
        <img src="{{ asset('images/album-400.jpg') }}" alt="{{ config('podcast.title') }}" width="400" height="400"
            class="w-44 sm:w-52 aspect-square rounded-xl object-cover ring-1 ring-stone-700 shrink-0">
        <div class="text-center sm:text-left">
            <h1 class="text-2xl font-bold text-amber-400 tracking-wide">EPISODE LOG</h1>
            <p class="text-stone-500 text-sm mt-1">All transmissions from the dungeon, catalogued.</p>
            <p class="text-stone-400 text-sm mt-4 leading-relaxed">
                A Dungeon Crawler Carl read-along. We go chapter by chapter, so you can follow along.
            </p>
            <div class="text-xs text-stone-600 font-bold tracking-widest mt-5 mb-2">LISTEN ON</div>
            @include('partials.listen-links', ['class' => 'justify-center sm:justify-start'])
        </div>
    </section>

    @if ($episodes->isEmpty())
        <div class="text-center py-20 text-stone-600">
            <div class="text-4xl mb-4">⚔</div>
            <p>No episodes yet. The crawl begins soon.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($episodes as $episode)
                <a href="{{ route('episodes.show', $episode) }}"
                    class="block border border-stone-800 hover:border-amber-800/60 bg-stone-900/50 hover:bg-stone-900 rounded p-5 transition-all group">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-3 mb-1">
                                <span
                                    class="text-xs text-amber-700 font-bold tracking-widest">{{ $episode->episode_label }}</span>
                                <span class="text-xs text-stone-600">{{ $episode->published_local->format('M j, Y') }}</span>
                            </div>
                            <h2 class="text-stone-100 font-semibold group-hover:text-amber-300 transition-colors line-clamp-2">
                                {{ $episode->title }}
                            </h2>
                            <p class="text-stone-500 text-sm mt-1 line-clamp-2">{{ $episode->description }}</p>
                        </div>
                        <div class="text-stone-600 text-sm shrink-0 pt-1">{{ $episode->duration_formatted }}</div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $episodes->links() }}
        </div>
    @endif
@endsection
