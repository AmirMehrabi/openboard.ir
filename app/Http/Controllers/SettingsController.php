<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function profile(Request $request): RedirectResponse
    {
        $data = $request->validate(['bio' => ['nullable', 'string', 'max:500']]);
        $request->user()->forceFill(['bio' => $data['bio'] ?? null])->save();

        return to_route('profile', $request->user()->name);
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12), 'max:72'],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => Hash::make($data['password']), 'remember_token' => str()->random(60)])->save();
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)->where('id', '<>', $request->session()->getId())->delete();
        }
        $request->session()->forget('board_moderator');
        $request->session()->regenerate();

        return back()->with('status', __('board.password_updated'));
    }

    public function export(Request $request): StreamedResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $user = $request->user();

        return response()->streamDownload(function () use ($user): void {
            echo '{"profile":'.json_encode($user->only(['name', 'email', 'bio', 'created_at']), JSON_THROW_ON_ERROR);
            foreach ([
                'submissions' => ['id', 'type', 'title', 'url', 'body', 'created_at'],
                'comments' => ['id', 'submission_id', 'parent_id', 'body', 'created_at'],
                'bookmarks' => ['submission_id'],
                'hidden_submissions' => ['submission_id'],
                'submission_votes' => ['submission_id', 'value', 'valid', 'created_at'],
                'comment_votes' => ['comment_id', 'value', 'valid', 'created_at'],
            ] as $table => $columns) {
                echo ',"'.$table.'":[';
                $first = true;
                foreach (DB::table($table)->where('user_id', $user->id)->select($columns)->orderBy($columns[0])->lazy(500) as $row) {
                    echo ($first ? '' : ',').json_encode($row, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
                    $first = false;
                }
                echo ']';
            }
            echo '}';
        }, 'openboard-account.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']);
    }
}
