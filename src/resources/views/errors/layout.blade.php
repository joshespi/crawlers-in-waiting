@extends('layouts.app')

@section('title', trim($__env->yieldContent('heading')))

@section('content')
    <div class="text-center py-20">
        <div class="text-5xl text-amber-500 mb-4">⚔</div>
        <div class="text-xs text-stone-600 font-bold tracking-widest mb-2">ERROR @yield('code')</div>
        <h1 class="text-2xl font-bold text-amber-400 tracking-wide mb-3">@yield('heading')</h1>
        <p class="text-stone-500 text-sm max-w-md mx-auto leading-relaxed">@yield('message')</p>
        <div class="mt-8">
            <a href="{{ route('home') }}"
               class="inline-block border border-amber-800/60 hover:border-amber-500 bg-amber-900/20 hover:bg-amber-900/40 text-amber-300 text-sm font-bold tracking-wide px-4 py-2 rounded transition-colors">
                Back to the episodes
            </a>
        </div>
    </div>
@endsection
