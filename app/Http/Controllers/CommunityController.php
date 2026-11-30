<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    public function profile(Request $request, string $username): View
    {
        $member = DB::table('users')->where('name', $username)->first(['id', 'name', 'bio', 'created_at']);
        abort_unless($member, 404);
        $tab = $request->query('tab') === 'comments' ? 'comments' : 'submissions';
        $entries = $tab === 'comments'
            ? DB::table('comments')->join('submissions', 'submissions.id', '=', 'comments.submission_id')
                ->whereNull('comments.hidden_at')->whereNull('submissions.hidden_at')->where('comments.user_id', $member->id)
                ->select('comments.*', 'submissions.title')
            : DB::table('submissions')->where('user_id', $member->id)->whereNull('hidden_at');
        $entries = $entries->orderByDesc($tab.'.id')->paginate(30)->withQueryString();

        return view('board.profile', compact('member', 'tab', 'entries'));
    }

    public function notifications(Request $request): View
    {
        $items = DB::table('board_notifications as notices')->join('comments', 'comments.id', '=', 'notices.comment_id')
            ->join('submissions', 'submissions.id', '=', 'comments.submission_id')
            ->where('notices.user_id', $request->user()->id)
            ->whereNull('submissions.hidden_at')->whereNull('comments.hidden_at')
            ->select('notices.*', 'comments.submission_id', 'submissions.title')
            ->orderByDesc('notices.id')->paginate(30);

        return view('board.notifications', compact('items'));
    }

    public function markRead(Request $request): RedirectResponse
    {
        DB::table('board_notifications')->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function report(Request $request, int $post): RedirectResponse
    {
        $data = $request->validate([
            'comment_id' => ['nullable', 'integer'],
            'reason' => ['required', Rule::in(['spam', 'duplicate', 'off_topic', 'harassment', 'misleading', 'other'])],
        ]);
        $comment = $data['comment_id'] ?? null;

        DB::transaction(function () use ($post, $request, $data, $comment): void {
            abort_unless(DB::table('submissions')->whereNull('hidden_at')->lockForUpdate()->find($post), 404);
            if ($comment !== null) {
                abort_unless(DB::table('comments')->where('submission_id', $post)->whereNull('hidden_at')->find($comment), 404);
            }

            DB::table('board_reports')->insertOrIgnore([
                'user_id' => $request->user()->id, 'submission_id' => $post, 'comment_id' => $comment,
                'target_key' => $comment === null ? 'submission:'.$post : 'comment:'.$comment,
                'reason' => $data['reason'], 'created_at' => now(),
            ]);
        }, 5);

        return back()->with('status', __('board.report_received'));
    }
}
