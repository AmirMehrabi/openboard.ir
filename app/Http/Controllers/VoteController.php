<?php

namespace App\Http\Controllers;

use App\Services\BoardRanking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VoteController extends Controller
{
    public function __invoke(Request $request, string $kind, int $target, BoardRanking $ranking): JsonResponse|RedirectResponse
    {
        abort_unless(config('board.voting'), 404);
        $value = (int) $request->validate(['value' => ['required', 'integer', Rule::in($kind === 'submission' ? [0, 1] : [-1, 0, 1])]])['value'];
        $user = $request->user();
        $table = $kind === 'submission' ? 'submissions' : 'comments';
        $key = $kind.'_id';

        $result = DB::transaction(function () use ($table, $target, $kind, $key, $value, $user, $ranking): array {
            if ($kind === 'comment') {
                $parent = DB::table('comments')->where('id', $target)->value('submission_id');
                abort_unless($parent && DB::table('submissions')->whereNull('hidden_at')->lockForUpdate()->find($parent), 404);
            }
            $item = DB::table($table)->whereNull('hidden_at')->lockForUpdate()->find($target);
            abort_unless($item, 404);
            abort_if((int) $item->user_id === (int) $user->id, 403);
            if ($value === -1) {
                $karma = DB::table('submissions')->where('user_id', $user->id)->whereNull('hidden_at')->sum('score')
                    + DB::table('comments')->where('user_id', $user->id)->whereNull('hidden_at')->sum('score');
                abort_unless(config('board.comment_downvotes')
                    && $user->created_at->lte(now()->subDays(config('board.downvote_account_days')))
                    && $karma >= config('board.downvote_karma'), 403);
            }

            $ballotKey = [$key => $target, 'user_id' => $user->id];
            $ballots = DB::table($kind.'_votes');
            $previous = $ballots->where($ballotKey)->first();
            abort_if($previous && ! $previous->valid, 403);

            if ($value === 0) {
                DB::table($kind.'_votes')->where($ballotKey)->delete();
            } else {
                DB::table($kind.'_votes')->upsert(
                    [$ballotKey + ['value' => $value, 'created_at' => now(), 'updated_at' => now()]],
                    array_keys($ballotKey),
                    ['value', 'updated_at'],
                );
            }

            $item->score += $value - ($previous->value ?? 0);
            $changes = ['score' => $item->score];
            if ($kind === 'submission') {
                $changes['ranking_score'] = $ranking->score($item);
            }
            DB::table($table)->where('id', $target)->update($changes);

            return ['value' => $value] + (config('board.scores') ? ['score' => $item->score] : []);
        }, 5);

        return $request->expectsJson() ? response()->json($result) : back();
    }
}
