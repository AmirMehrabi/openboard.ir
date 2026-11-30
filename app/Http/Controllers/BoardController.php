<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BoardController extends Controller
{
    public function index(Request $request): View
    {
        $feeds = ['new', 'ask', 'show', 'active'];
        if (config('board.ranked')) {
            array_unshift($feeds, 'top');
        }
        $feed = $request->query('feed');
        $feed = in_array($feed, [...$feeds, 'search', 'bookmarks', 'hidden'], true) ? $feed : $feeds[0];
        abort_if(in_array($feed, ['bookmarks', 'hidden'], true) && ! $request->user(), 403);

        $posts = DB::table('submissions as posts')->join('users', 'users.id', '=', 'posts.user_id')
            ->whereNull('posts.hidden_at')->select('posts.*', 'users.name');
        if (in_array($feed, ['ask', 'show'], true)) {
            $posts->where('posts.type', $feed);
        }
        if ($feed === 'bookmarks') {
            $posts->join('bookmarks', 'bookmarks.submission_id', '=', 'posts.id')
                ->where('bookmarks.user_id', $request->user()->id);
        }
        if ($request->user() && $feed !== 'bookmarks') {
            $hidden = DB::table('hidden_submissions')->where('user_id', $request->user()->id)->select('submission_id');
            if ($feed === 'hidden') {
                $posts->whereIn('posts.id', $hidden);
            } else {
                $posts->whereNotIn('posts.id', $hidden);
            }
        }
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        if ($feed === 'search' && $search !== '') {
            $normalized = strtr($search, ['ي' => 'ی', 'ك' => 'ک', '!' => '!!', '%' => '!%', '_' => '!_']);
            $pattern = '%'.mb_strtolower($normalized).'%';
            $posts->where(function ($query) use ($pattern): void {
                foreach (['posts.title', 'posts.body', 'posts.url', 'users.name'] as $column) {
                    $query->orWhereRaw("lower(replace(replace($column, 'ي', 'ی'), 'ك', 'ک')) like ? escape '!'", [$pattern]);
                }
                $query->orWhereExists(DB::table('comments')->selectRaw('1')
                    ->whereColumn('comments.submission_id', 'posts.id')->whereNull('comments.hidden_at')
                    ->whereRaw("lower(replace(replace(comments.body, 'ي', 'ی'), 'ك', 'ک')) like ? escape '!'", [$pattern]));
            });
        }
        $posts->selectSub(DB::table('comments')->whereColumn('submission_id', 'posts.id')->whereNull('hidden_at')->selectRaw('count(*)'), 'comment_count');
        $order = match ($feed) {
            'top' => 'ranking_score',
            'active' => 'last_activity_at',
            default => 'created_at',
        };
        $submissions = $posts->orderByDesc('posts.'.$order)->orderByDesc('posts.created_at')->orderByDesc('posts.id')->paginate(30)->withQueryString();

        return view('board.feed', compact('submissions', 'feeds', 'feed', 'search'));
    }

    public function show(Request $request, int $post): View
    {
        $item = DB::table('submissions')->join('users', 'users.id', '=', 'submissions.user_id')
            ->whereNull('submissions.hidden_at')->select('submissions.*', 'users.name')->where('submissions.id', $post)->first();
        abort_unless($item, 404);

        $query = DB::table('comments')->join('users', 'users.id', '=', 'comments.user_id')
            ->where('comments.submission_id', $post)->select('comments.*', 'users.name');
        $comments = (clone $query)->orderBy('comments.id')->paginate(100, ['comments.*'], 'thread')->withQueryString();
        $pageIds = $comments->getCollection()->pluck('id')->flip();
        $inThread = $comments->getCollection()->keyBy('id');
        $ancestors = $inThread->pluck('parent_id')->filter()->unique()->diff($inThread->keys());
        while ($ancestors->isNotEmpty()) {
            $parents = (clone $query)->whereIn('comments.id', $ancestors)->get()->keyBy('id');
            $inThread = $inThread->union($parents);
            $ancestors = $parents->pluck('parent_id')->filter()->unique()->diff($inThread->keys());
        }
        $threads = $inThread->sortKeys()->groupBy(fn ($comment) => $comment->parent_id ?? 0);
        $viewer = $request->user();
        $ballots = collect();
        $vote = 0;
        $saved = false;
        $canDownvote = false;
        $hidden = false;
        if ($viewer) {
            $hidden = DB::table('hidden_submissions')->where('user_id', $viewer->id)->where('submission_id', $post)->exists();
            $saved = DB::table('bookmarks')->where('user_id', $viewer->id)->where('submission_id', $post)->exists();
            if (config('board.voting')) {
                $vote = DB::table('submission_votes')->where('user_id', $viewer->id)->where('submission_id', $post)->where('valid', true)->value('value') ?? 0;
                $ballots = DB::table('comment_votes')->where('user_id', $viewer->id)->where('valid', true)
                    ->whereIn('comment_id', $comments->getCollection()->pluck('id'))->pluck('value', 'comment_id');
                $canDownvote = config('board.comment_downvotes')
                    && $viewer->created_at->lte(now()->subDays(config('board.downvote_account_days')))
                    && (DB::table('submissions')->where('user_id', $viewer->id)->whereNull('hidden_at')->sum('score')
                        + DB::table('comments')->where('user_id', $viewer->id)->whereNull('hidden_at')->sum('score')) >= config('board.downvote_karma');
            }
        }

        return view('board.post', compact('item', 'threads', 'comments', 'vote', 'ballots', 'saved', 'canDownvote', 'hidden', 'pageIds'));
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['link', 'ask', 'show'])],
            'title' => ['required', 'string', 'max:200'],
            'url' => ['exclude_if:type,ask', 'required_if:type,link', 'nullable', 'url:http,https', 'max:2048'],
            'body' => ['required_if:type,ask', 'required_without:url', 'nullable', 'string', 'max:15000'],
        ]);

        $url = $data['url'] ?? null;
        $urlKey = null;
        if ($url) {
            $parts = parse_url($url);
            if (isset($parts['user']) || isset($parts['pass'])) {
                throw ValidationException::withMessages(['url' => __('board.invalid_link')]);
            }
            $query = collect(explode('&', $parts['query'] ?? ''))
                ->reject(fn (string $part) => $part === '' || preg_match('/^(utm_[^=]+|fbclid|gclid)=/i', $part))
                ->implode('&');
            $port = $parts['port'] ?? null;
            $host = strtolower($parts['host']).(in_array($port, [null, 80, 443], true) ? '' : ':'.$port);
            $urlKey = hash('sha256', $host.($parts['path'] ?? '/').($query === '' ? '' : '?'.$query));
        }

        try {
            $id = DB::table('submissions')->insertGetId($data + [
                'user_id' => $request->user()->id, 'url_key' => $urlKey,
                'created_at' => now(), 'updated_at' => now(), 'last_activity_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if (! $urlKey || ! DB::table('submissions')->where('url_key', $urlKey)->exists()) {
                throw $exception;
            }
            throw ValidationException::withMessages(['url' => __('board.duplicate')]);
        }

        return to_route('post.show', ['post' => $id]);
    }

    public function comment(Request $request, int $post): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000'], 'parent_id' => ['nullable', 'integer']]);

        $id = DB::transaction(function () use ($request, $post, $data): int {
            $submission = DB::table('submissions')->whereNull('hidden_at')->lockForUpdate()->find($post);
            abort_unless($submission, 404);
            abort_if($submission->locked_at, 403);
            $parent = $data['parent_id'] ?? null;
            $ancestor = $parent;
            for ($depth = 0; $ancestor !== null; $depth++) {
                abort_if($depth >= 8, 422);
                $row = DB::table('comments')->where('submission_id', $post)->find($ancestor);
                abort_unless($row && ($depth > 0 || ! $row->hidden_at), 422);
                $ancestor = $row->parent_id;
            }

            DB::table('submissions')->where('id', $post)->update(['last_activity_at' => now()]);

            $id = DB::table('comments')->insertGetId([
                'submission_id' => $post, 'user_id' => $request->user()->id, 'parent_id' => $parent,
                'body' => $data['body'], 'created_at' => now(), 'updated_at' => now(),
            ]);

            $recipient = $parent === null ? $submission->user_id : DB::table('comments')->where('id', $parent)->value('user_id');
            if ((int) $recipient !== (int) $request->user()->id) {
                DB::table('board_notifications')->insert(['user_id' => $recipient, 'comment_id' => $id, 'created_at' => now()]);
            }

            return $id;
        }, 5);

        $position = DB::table('comments')->where('submission_id', $post)->where('id', '<=', $id)->count();

        return redirect(route('post.show', ['post' => $post, 'thread' => (int) ceil($position / 100)]).'#comment-'.$id);
    }

    public function bookmark(Request $request, int $post): RedirectResponse
    {
        $saved = $request->validate(['saved' => ['required', 'boolean']])['saved'];
        abort_unless(DB::table('submissions')->whereNull('hidden_at')->find($post), 404);
        $key = ['user_id' => $request->user()->id, 'submission_id' => $post];
        if ($saved) {
            DB::table('bookmarks')->insertOrIgnore($key);
        } else {
            DB::table('bookmarks')->where($key)->delete();
        }

        return back();
    }

    public function hide(Request $request, int $post): RedirectResponse
    {
        $hidden = $request->validate(['hidden' => ['required', 'boolean']])['hidden'];
        abort_unless(DB::table('submissions')->whereNull('hidden_at')->find($post), 404);
        $key = ['user_id' => $request->user()->id, 'submission_id' => $post];
        if ($hidden) {
            DB::table('hidden_submissions')->insertOrIgnore($key);
        } else {
            DB::table('hidden_submissions')->where($key)->delete();
        }

        return back();
    }

    public function updateComment(Request $request, int $post, int $comment): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $this->changeComment($request, $post, $comment, ['body' => $data['body'], 'edited_at' => now()]);

        return back();
    }

    public function deleteComment(Request $request, int $post, int $comment): RedirectResponse
    {
        $this->changeComment($request, $post, $comment, ['deleted_at' => now(), 'hidden_at' => now(), 'body' => '']);

        return back();
    }

    private function changeComment(Request $request, int $post, int $comment, array $changes): void
    {
        DB::transaction(function () use ($request, $post, $comment, $changes): void {
            abort_unless(DB::table('submissions')->whereNull('hidden_at')->lockForUpdate()->find($post), 404);
            $target = DB::table('comments')->where('submission_id', $post)->whereNull('hidden_at')->where('id', $comment);
            $row = (clone $target)->lockForUpdate()->first();
            abort_unless($row, 404);
            abort_unless((int) $row->user_id === (int) $request->user()->id, 403);

            $target->update($changes + ['updated_at' => now()]);
        }, 5);
    }
}
