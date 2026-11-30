<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;

class HomepageController extends Controller
{
    private const FEEDS = ['top', 'new', 'ask', 'show', 'active'];

    public function __invoke(Request $request): View
    {
        $locale = $request->query('lang') === 'en' ? 'en' : 'fa';
        $feeds = self::FEEDS;
        $feed = $request->query('feed');
        if (! in_array($feed, $feeds, true)) {
            $feed = 'top';
        }

        App::setLocale($locale);

        $fixtures = $this->fixtures();

        $items = match ($feed) {
            'new' => $fixtures->sortBy('age'),
            'ask', 'show' => $fixtures->where('type', $feed),
            'active' => $fixtures->where('comments', '>', 0)->sortBy('activity'),
            default => $fixtures,
        };

        $page = LengthAwarePaginator::resolveCurrentPage();
        $submissions = new LengthAwarePaginator(
            $items->forPage($page, 30)->values(),
            $items->count(),
            30,
            $page,
            ['path' => route('home'), 'query' => ['lang' => $locale, 'feed' => $feed]],
        );

        return view('home', compact('locale', 'feeds', 'feed', 'submissions'));
    }

    public function show(Request $request, int $post): View
    {
        $item = $this->fixtures()->get($post - 1);
        abort_if($item === null, 404);

        $locale = $request->query('lang') === 'en' ? 'en' : 'fa';
        App::setLocale($locale);

        $feeds = self::FEEDS;
        $feed = null;
        $discussion = require resource_path('fixtures/discussions.php');
        $body = $discussion['bodies'][$post] ?? $discussion['descriptions'][$item['type']];
        $threads = $item['comments'] > 0
            ? ($discussion['threads'][$post] ?? $discussion['threads']['default'])
            : [];

        return view('post', compact('locale', 'feeds', 'feed', 'item', 'body', 'threads'));
    }

    private function fixtures(): Collection
    {
        return collect(require resource_path('fixtures/submissions.php'))->map(
            function (array $entry, int $index): array {
                [$type, $title, $url, $author, $age, $score, $comments, $activity] = $entry;

                return [
                    'id' => $index + 1,
                    'type' => $type,
                    'title' => $title,
                    'url' => $url,
                    'domain' => $url ? parse_url($url, PHP_URL_HOST) : null,
                    'author' => $author,
                    'age' => $age,
                    'score' => $score,
                    'comments' => $comments,
                    'activity' => $activity,
                    'reportable' => $index % 5 === 0,
                ];
            },
        );
    }
}
