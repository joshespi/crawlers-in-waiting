<?php

namespace App\Http\Controllers;

use App\Models\Episode;

class EpisodeController extends Controller
{
    public function index()
    {
        $episodes = Episode::published()->newest()->paginate(12);

        return view('episodes.index', compact('episodes'));
    }

    public function show(Episode $episode)
    {
        // Drafts and scheduled episodes are only previewable by a logged-in admin.
        abort_unless($episode->is_live || auth()->check(), 404);

        return view('episodes.show', [
            'episode'  => $episode,
            'previous' => $episode->previousEpisode(),
            'next'     => $episode->nextEpisode(),
        ]);
    }
}
