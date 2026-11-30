<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BoardRanking
{
    public function score(object $submission): float
    {
        $age = max(0, Carbon::parse($submission->created_at)->diffInHours(now()));
        $offset = max(0.01, config('board.rank_offset'));
        $gravity = max(0, config('board.rank_gravity'));

        return max($submission->score - $submission->ranking_penalty, 0) / (($age + $offset) ** $gravity);
    }

    public function refresh(bool $reconcile = false): void
    {
        foreach ($reconcile ? ['submissions', 'comments'] : ['submissions'] as $table) {
            $key = rtrim($table, 's').'_id';
            DB::table($table)->select('id')->chunkById(250, function ($rows) use ($table, $key, $reconcile): void {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($table, $key, $reconcile, $row): void {
                        $target = DB::table($table)->lockForUpdate()->find($row->id);
                        if (! $target) {
                            return;
                        }
                        $changes = [];
                        if ($reconcile) {
                            $target->score = DB::table(rtrim($table, 's').'_votes')
                                ->where($key, $row->id)->where('valid', true)->sum('value');
                            $changes['score'] = $target->score;
                        }
                        if ($table === 'submissions') {
                            $changes['ranking_score'] = $this->score($target);
                        }
                        DB::table($table)->where('id', $row->id)->update($changes);
                    }, 5);
                }
            });
        }
    }
}
