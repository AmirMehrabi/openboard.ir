<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\JalaliDate;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LiveBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['board.demo' => false]);
        Route::middleware('web')->group(base_path('routes/web.php'));
        app('router')->getRoutes()->refreshNameLookups();
    }

    public function test_registration_requires_email_verification_before_posting(): void
    {
        Notification::fake();
        $this->post('/register', [
            'name' => 'new-member', 'email' => 'Member@example.org',
            'password' => 'example-long-password', 'password_confirmation' => 'example-long-password',
        ])->assertRedirect('/login');
        $user = User::where('email', 'member@example.org')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertGuest();
        $this->post('/login', ['email' => 'member@example.org', 'password' => 'example-long-password'])->assertRedirect();
        $this->get('/submit')->assertRedirect('/verify-email');

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertRedirect('/');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/submit')->assertOk();
    }

    public function test_authentication_mail_is_persian_with_an_embedded_logo_and_plain_text(): void
    {
        app()->setLocale('en');
        $user = User::factory()->unverified()->create();
        $transport = Mail::getSymfonyTransport();
        $user->sendEmailVerificationNotification();
        $user->notify(new ResetPassword('test-reset-token'));

        $verification = $transport->messages()[0]->getOriginalMessage();
        $reset = $transport->messages()[1]->getOriginalMessage();
        foreach ([$verification, $reset] as $email) {
            $this->assertStringContainsString('lang="fa" dir="rtl"', $email->getHtmlBody());
            $this->assertStringContainsString('cid:', $email->getHtmlBody());
            $this->assertSame('image/png', $email->getAttachments()[0]->getMediaType().'/'.$email->getAttachments()[0]->getMediaSubtype());
            $this->assertStringContainsString('اوپن‌بورد', $email->getTextBody());
        }

        $this->assertSame('تأیید نشانی ایمیل در اوپن‌بورد', $verification->getSubject());
        $this->assertStringContainsString('signature=', $verification->getTextBody());
        $this->assertSame('بازنشانی گذرواژهٔ اوپن‌بورد', $reset->getSubject());
        $this->assertStringContainsString('/reset-password/test-reset-token?email=', $reset->getTextBody());
    }

    public function test_live_post_and_nested_comment_round_trip(): void
    {
        $this->actingAs(User::factory()->create());
        $post = $this->post('/submit', ['type' => 'ask', 'title' => 'A real question', 'body' => 'Where do I start?']);
        $id = DB::table('submissions')->value('id');
        $post->assertRedirect('/item/'.$id);
        $this->get('/?lang=en')->assertOk()->assertSee('A real question')->assertDontSee('Sample data');
        $this->get('/item/'.$id)->assertOk()->assertSee('Where do I start?')->assertSee('name="body"', false);

        $this->post('/item/'.$id.'/comments', ['body' => 'First answer'])->assertRedirect();
        $parent = DB::table('comments')->value('id');
        $this->post('/item/'.$id.'/comments', ['body' => 'Nested answer', 'parent_id' => $parent])->assertRedirect();
        $this->get('/item/'.$id)->assertOk()->assertSeeInOrder(['First answer', 'Nested answer']);
    }

    public function test_pasted_urls_are_linked_in_posts_and_comments_with_html_escaped(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/submit', ['type' => 'ask', 'title' => 'URLs', 'body' => 'بخوانید (https://example.org/a_(b))، <b>نمونه</b>'])->assertRedirect();
        $id = DB::table('submissions')->value('id');
        $this->post('/item/'.$id.'/comments', ['body' => 'https://example.net/?a=1&b=2. <script>alert(1)</script>'])->assertRedirect();

        $this->get('/item/'.$id)->assertOk()
            ->assertSee('href="https://example.org/a_(b)"', false)
            ->assertSee('href="https://example.net/?a=1&amp;b=2"', false)
            ->assertSee('rel="ugc nofollow"', false)
            ->assertSee('&lt;b&gt;نمونه&lt;/b&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_guidelines_show_the_openboard_rules_in_persian(): void
    {
        $this->get('/guidelines?lang=fa')->assertOk()
            ->assertSeeText('چه چیزی بفرستیم؟')
            ->assertSeeText('هنگام ارسال مطلب')
            ->assertSeeText('در گفتگو')
            ->assertSeeText('با الهام از راهنمای هکر نیوز');
    }

    public function test_paginated_replies_keep_their_earlier_parent_context(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->post('/submit', ['type' => 'ask', 'title' => 'Long discussion', 'body' => 'Body'])->assertRedirect();
        $post = DB::table('submissions')->value('id');
        $base = ['submission_id' => $post, 'user_id' => $member->id, 'created_at' => now(), 'updated_at' => now()];
        $parent = DB::table('comments')->insertGetId($base + ['body' => 'Original parent']);
        DB::table('comments')->insert(array_fill(0, 99, $base + ['body' => 'Other branch']));
        $reply = DB::table('comments')->insertGetId($base + ['body' => 'Later reply', 'parent_id' => $parent]);

        $this->get('/item/'.$post.'?thread=2&lang=en')->assertOk()
            ->assertSeeInOrder(['id="comment-'.$parent.'"', 'Earlier context', 'Original parent', 'id="comment-'.$reply.'"', 'Later reply'], false)
            ->assertDontSee('Other branch');
    }

    public function test_vote_gate_privacy_idempotency_retraction_and_reconciliation(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $this->actingAs($author)->post('/submit', ['type' => 'ask', 'title' => 'Vote subject', 'body' => 'Body'])->assertRedirect();
        $id = DB::table('submissions')->value('id');
        $vote = '/vote/submission/'.$id;

        $this->actingAs($voter)->postJson($vote, ['value' => 1])->assertNotFound();
        config(['board.voting' => true]);
        $this->actingAs($author)->postJson($vote, ['value' => 1])->assertForbidden();
        $this->actingAs($voter)->postJson($vote, ['value' => -1])->assertUnprocessable();
        $this->postJson($vote, ['value' => 1])->assertExactJson(['value' => 1]);
        $this->postJson($vote, ['value' => 1])->assertExactJson(['value' => 1]);
        $this->assertDatabaseCount('submission_votes', 1);
        $this->assertDatabaseHas('submissions', ['id' => $id, 'score' => 1]);
        DB::table('submissions')->where('id', $id)->update(['score' => 91]);
        $this->artisan('board:rank', ['--reconcile' => true])->assertSuccessful();
        $this->assertDatabaseHas('submissions', ['id' => $id, 'score' => 1]);
        config(['board.scores' => true]);
        $this->postJson($vote, ['value' => 0])->assertExactJson(['value' => 0, 'score' => 0]);
        $this->assertDatabaseCount('submission_votes', 0);
    }

    public function test_reports_require_a_verified_moderator(): void
    {
        $member = User::factory()->create();
        $moderator = User::factory()->create();
        $moderator->forceFill(['moderator' => true])->save();
        $this->actingAs($member)->post('/submit', ['type' => 'ask', 'title' => 'Reported question', 'body' => 'Body'])->assertRedirect();
        $id = DB::table('submissions')->value('id');
        $this->post('/item/'.$id.'/report', ['reason' => 'spam'])->assertRedirect();
        $this->assertDatabaseCount('board_reports', 1);
        $report = DB::table('board_reports')->value('id');
        $this->get('/moderation')->assertForbidden();
        $this->post('/moderation/'.$report, ['action' => 'hide', 'reason' => 'Reviewed'])->assertForbidden();
        $this->actingAs($moderator)->get('/moderation')->assertOk()->assertSee('Reported question');
        $this->post('/moderation/'.$report, ['action' => 'hide', 'reason' => 'Reviewed'])->assertRedirect('/moderation');
        $this->assertDatabaseHas('board_moderation_log', ['user_id' => $moderator->id, 'action' => 'hide']);
        $this->get('/item/'.$id)->assertNotFound();
    }

    public function test_sole_verified_account_can_be_granted_moderation_access(): void
    {
        $member = User::factory()->create();

        $this->artisan('board:moderator', ['--only-user' => true])->assertSuccessful();
        $this->assertDatabaseHas('users', ['id' => $member->id, 'moderator' => true]);

        $anotherMember = User::factory()->create();
        $this->artisan('board:moderator', ['--only-user' => true])->assertFailed();
        $this->assertDatabaseHas('users', ['id' => $anotherMember->id, 'moderator' => false]);
    }

    public function test_regular_login_sets_a_persistent_thirty_day_session_cookie(): void
    {
        $this->freezeSecond(function (): void {
            $member = User::factory()->create();
            $response = $this->post('/login', ['email' => $member->email, 'password' => 'password']);

            $response->assertRedirect('/');
            $cookie = $response->getCookie(config('session.cookie'), false);
            $this->assertNotNull($cookie);
            $this->assertSame(now()->addDays(30)->timestamp, $cookie->getExpiresTime());
        });
    }

    public function test_rss_and_search_use_live_content(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/submit', ['type' => 'ask', 'title' => 'بحث كتاب & کتاب', 'body' => 'Body'])->assertRedirect();
        $this->get('/?feed=search&q=کتاب')->assertOk()->assertSee('بحث كتاب & کتاب');
        $this->get('/rss')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->assertSee('بحث كتاب &amp; کتاب', false);
        $this->get('/rss/top')->assertNotFound();
    }

    public function test_jalali_date_rolls_over_at_tehran_midnight(): void
    {
        app()->setLocale('en');
        $this->assertSame('1405/01/01 00:00', JalaliDate::format('2026-03-20 20:30:00'));
        app()->setLocale('fa');
        $this->assertSame('۱۴۰۴/۱۲/۲۹ ۲۳:۵۹', JalaliDate::format('2026-03-20 20:29:00'));
    }
}
