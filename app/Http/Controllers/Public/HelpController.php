<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Content;
use Illuminate\View\View;

/** User guide: simple step-by-step topics in English and Hindi. */
class HelpController extends Controller
{
    public function index(): View
    {
        return view('public.help.index', ['topics' => Content::get('guide')]);
    }

    public function show(string $topic): View
    {
        $topics = Content::get('guide');
        abort_unless(isset($topics[$topic]), 404);
        $keys = array_keys($topics);
        $i = (int) array_search($topic, $keys, true);

        return view('public.help.show', [
            'topics' => $topics, 'key' => $topic, 'topic' => $topics[$topic],
            'prev' => $keys[$i - 1] ?? null, 'next' => $keys[$i + 1] ?? null,
        ]);
    }
}
