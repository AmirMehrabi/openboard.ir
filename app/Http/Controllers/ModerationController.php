<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class ModerationController extends Controller
{
    public function index(Request $request): View
    {
        $unlocked = $this->unlocked($request);
        $reports = $unlocked ? DB::table('board_reports as reports')
            ->join('submissions', 'submissions.id', '=', 'reports.submission_id')
            ->leftJoin('comments', 'comments.id', '=', 'reports.comment_id')
            ->select('reports.*', 'submissions.title', 'comments.body as comment_body')
            ->orderByRaw('case when reports.resolved_at is null then 0 else 1 end')
            ->orderByDesc('reports.id')->paginate(25) : null;

        return view('board.moderation', compact('unlocked', 'reports'));
    }

    public function unlock(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:72'], 'code' => ['required', 'digits:6']]);
        $user = $request->user();
        $verified = Hash::check($data['password'], $user->password)
            && Cache::lock('board:totp:'.$user->id, 10)->get(fn () => $provider->verify($user->moderator_secret, $data['code']));
        if (! $verified) {
            throw ValidationException::withMessages(['code' => __('board.moderator_failed')]);
        }
        $request->session()->regenerate();
        $request->session()->put('board_moderator', [
            'proof' => hash('sha256', $user->moderator_secret.$user->password),
            'expires' => now()->addMinutes(30)->timestamp,
        ]);

        return to_route('moderation');
    }

    public function resolve(Request $request, int $report): RedirectResponse
    {
        abort_unless($this->unlocked($request), 403);
        $data = $request->validate([
            'action' => ['required', Rule::in(['dismiss', 'hide', 'restore', 'lock', 'unlock'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($report, $data, $request): void {
            $flag = DB::table('board_reports')->lockForUpdate()->find($report);
            abort_unless($flag, 404);
            $submission = DB::table('submissions')->where('id', $flag->submission_id);
            abort_unless((clone $submission)->lockForUpdate()->first(), 404);
            $target = $flag->comment_id === null ? $submission : DB::table('comments')->whereNull('deleted_at')->where('id', $flag->comment_id);
            match ($data['action']) {
                'hide' => $target->update(['hidden_at' => now()]),
                'restore' => $target->update(['hidden_at' => null]),
                'lock' => $submission->update(['locked_at' => now()]),
                'unlock' => $submission->update(['locked_at' => null]),
                default => null,
            };
            DB::table('board_reports')->where('id', $report)->update(['resolved_at' => now()]);
            DB::table('board_moderation_log')->insert([
                'user_id' => $request->user()->id, 'report_id' => $report, 'action' => $data['action'],
                'reason' => $data['reason'], 'created_at' => now(),
            ]);
        }, 5);

        return to_route('moderation');
    }

    private function unlocked(Request $request): bool
    {
        $proof = $request->session()->get('board_moderator', []);

        return ($proof['expires'] ?? 0) > now()->timestamp
            && hash_equals(hash('sha256', $request->user()->moderator_secret.$request->user()->password), $proof['proof'] ?? '');
    }
}
