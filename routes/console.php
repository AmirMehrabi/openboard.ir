<?php

use App\Models\User;
use App\Services\BoardRanking;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

Artisan::command('board:rank {--reconcile : Repair vote totals from valid ballots}', function (BoardRanking $ranking): void {
    $ranking->refresh($this->option('reconcile'));
})->purpose('Refresh submission rankings and optionally reconcile ballots');

Artisan::command('board:moderator {email}', function (string $email, TwoFactorAuthenticationProvider $provider): int {
    $user = User::query()->where('email', mb_strtolower($email))->first();
    if (! $user?->hasVerifiedEmail()) {
        $this->error('A verified member with that email is required.');

        return 1;
    }
    $secret = $provider->generateSecretKey(32);
    $user->forceFill(['moderator' => true, 'moderator_secret' => $secret])->save();
    $this->info('Add this time-based secret to the moderator’s authenticator. It is shown once.');
    $this->line($secret);

    return 0;
})->purpose('Grant moderator access to a verified member');

Artisan::command('board:invalidate-vote {kind} {target} {voter} {--by=} {--reason=}', function (BoardRanking $ranking): int {
    $kind = $this->argument('kind');
    $target = filter_var($this->argument('target'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $reason = trim((string) $this->option('reason'));
    $actor = User::where('email', mb_strtolower((string) $this->option('by')))->first();
    $voter = User::where('name', $this->argument('voter'))->first();
    if (! in_array($kind, ['submission', 'comment'], true) || ! $target || ! $voter
        || ! $actor?->moderator || ! $actor->hasVerifiedEmail() || $reason === '') {
        $this->error('Provide a valid target, voter, moderator and review reason.');

        return 1;
    }

    $changed = DB::transaction(function () use ($kind, $target, $voter, $actor, $reason, $ranking): bool {
        $row = DB::table($kind.'s')->lockForUpdate()->find($target);
        $ballot = DB::table($kind.'_votes')->where($kind.'_id', $target)->where('user_id', $voter->id)->where('valid', true);
        $value = (clone $ballot)->value('value');
        if (! $row || $value === null) {
            return false;
        }

        $ballot->update(['valid' => false, 'updated_at' => now()]);
        $row->score -= $value;
        $changes = ['score' => $row->score];
        if ($kind === 'submission') {
            $changes['ranking_score'] = $ranking->score($row);
        }
        DB::table($kind.'s')->where('id', $target)->update($changes);
        DB::table('board_vote_reviews')->insert([
            'user_id' => $voter->id, 'moderator_id' => $actor->id, 'kind' => $kind,
            'target_id' => $target, 'reason' => $reason, 'created_at' => now(),
        ]);

        return true;
    }, 5);

    $this->info($changed ? 'Ballot invalidated and score updated.' : 'No valid ballot found.');

    return $changed ? 0 : 1;
})->purpose('Record a reviewed ballot invalidation from a private operator terminal');

Schedule::command('board:rank')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('board:rank --reconcile')->dailyAt('03:15')->withoutOverlapping();
