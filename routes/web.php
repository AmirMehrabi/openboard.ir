<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\FeedExportController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VoteController;
use App\Http\Middleware\BoardLocale;
use App\Http\Middleware\BoardParticipation;
use Illuminate\Support\Facades\Route;

if (config('board.demo')) {
    abort_if(app()->environment('production'), 503, 'Demo data is disabled in production.');

    Route::get('/', HomepageController::class)->withoutMiddleware('web')->name('home');
    Route::get('/item/{post}', [HomepageController::class, 'show'])
        ->whereNumber('post')->withoutMiddleware('web')->name('post.show');

    return;
}

Route::get('/rss/{feed?}', FeedExportController::class)->whereIn('feed', ['new', 'top', 'ask', 'show'])->name('rss');

Route::middleware([BoardLocale::class, 'auth.session'])->group(function (): void {
    Route::get('/', [BoardController::class, 'index'])->name('home');
    Route::get('/item/{post}', [BoardController::class, 'show'])->whereNumber('post')->name('post.show');

    Route::get('/u/{username}', [CommunityController::class, 'profile'])->where('username', '[A-Za-z0-9_-]+')->name('profile');

    Route::view('/about', 'board.community', ['page' => 'about'])->name('about');
    Route::view('/guidelines', 'board.community', ['page' => 'guidelines'])->name('guidelines');

    Route::middleware('guest')->group(function (): void {
        Route::view('/login', 'board.account', ['screen' => 'login'])->name('login');
        Route::view('/register', 'board.account', ['screen' => 'register'])->name('register');
        Route::view('/forgot-password', 'board.account', ['screen' => 'forgot'])->name('password.request');
        Route::get('/reset-password/{token}', fn (string $token) => view('board.account', ['screen' => 'reset', 'token' => $token]))->name('password.reset');

        Route::middleware('throttle:6,1')->group(function (): void {
            Route::post('/login', [AccountController::class, 'login']);
            Route::post('/register', [AccountController::class, 'register']);
            Route::post('/forgot-password', [AccountController::class, 'forgot'])->name('password.email');
            Route::post('/reset-password', [AccountController::class, 'reset'])->name('password.update');
        });
    });

    Route::middleware('auth')->group(function (): void {
        Route::view('/settings', 'board.settings')->name('settings');
        Route::post('/settings/profile', [SettingsController::class, 'profile'])->middleware('throttle:12,1')->name('settings.profile');
        Route::post('/settings/password', [SettingsController::class, 'password'])->middleware('throttle:5,1')->name('settings.password');
        Route::post('/settings/export', [SettingsController::class, 'export'])->middleware('throttle:4,1')->name('settings.export');
        Route::get('/notifications', [CommunityController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [CommunityController::class, 'markRead'])->name('notifications.read');
        Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
        Route::view('/verify-email', 'board.account', ['screen' => 'verify'])->name('verification.notice');
        Route::get('/verify-email/{id}/{hash}', [AccountController::class, 'verify'])
            ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/email/verification-notification', [AccountController::class, 'resend'])
            ->middleware('throttle:3,1')->name('verification.send');
    });

    Route::middleware(['auth', 'verified', BoardParticipation::class, 'can:moderate'])->group(function (): void {
        Route::get('/moderation', [ModerationController::class, 'index'])->name('moderation');
        Route::post('/moderation/unlock', [ModerationController::class, 'unlock'])->middleware('throttle:5,1')->name('moderation.unlock');
        Route::post('/moderation/{report}', [ModerationController::class, 'resolve'])->whereNumber('report')->name('moderation.resolve');
    });

    Route::middleware(['auth', 'verified', BoardParticipation::class])->group(function (): void {
        Route::view('/submit', 'board.submit')->name('submit');
        Route::post('/submit', [BoardController::class, 'create'])->middleware('throttle:6,1');
        Route::post('/item/{post}/comments', [BoardController::class, 'comment'])->whereNumber('post')
            ->middleware('throttle:12,1')->name('comment.store');
        Route::post('/item/{post}/bookmark', [BoardController::class, 'bookmark'])->whereNumber('post')
            ->middleware('throttle:30,1')->name('bookmark.update');
        Route::post('/item/{post}/hide', [BoardController::class, 'hide'])->whereNumber('post')
            ->middleware('throttle:30,1')->name('submission.hide');
        Route::patch('/item/{post}/comments/{comment}', [BoardController::class, 'updateComment'])->whereNumber(['post', 'comment'])
            ->middleware('throttle:12,1')->name('comment.update');
        Route::delete('/item/{post}/comments/{comment}', [BoardController::class, 'deleteComment'])->whereNumber(['post', 'comment'])
            ->middleware('throttle:12,1')->name('comment.delete');
        Route::post('/item/{post}/report', [CommunityController::class, 'report'])->whereNumber('post')
            ->middleware('throttle:6,1')->name('report.store');
        Route::post('/vote/{kind}/{target}', VoteController::class)->whereIn('kind', ['submission', 'comment'])->whereNumber('target')
            ->middleware('throttle:30,1')->name('vote.update');
    });
});
