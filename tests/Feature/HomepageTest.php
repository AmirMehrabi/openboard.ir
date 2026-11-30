<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomepageTest extends TestCase
{
    public function test_persian_homepage_renders_without_a_database(): void
    {
        config(['session.driver' => 'database', 'database.default' => 'unavailable']);

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="fa" dir="rtl"', false)
            ->assertSeeText('داده‌های نمونه');
    }

    public function test_english_interface_keeps_original_fixture_titles(): void
    {
        $this->get('/?lang=en')
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSeeText('Sample data')
            ->assertSeeText('چرا SQLite برای پروژه‌های کوچک انتخاب خوبی است؟');
    }

    public function test_sample_feeds_filter_and_sort(): void
    {
        $this->get('/?feed=ask')->assertOk()
            ->assertSee('data-submission="ask"', false)
            ->assertDontSee('data-submission="link"', false)
            ->assertDontSee('data-submission="show"', false);

        $this->get('/?feed=show')->assertOk()
            ->assertSee('data-submission="show"', false)
            ->assertDontSee('data-submission="ask"', false)
            ->assertDontSee('data-submission="link"', false);

        $this->get('/?feed=new')->assertOk()->assertSeeTextInOrder([
            'What happens when you type a URL into your browser?',
            'Show OpenBoard: A local-first notebook for field research',
            'پروژه‌ام: یک ابزار کوچک برای خواندن RSS فارسی',
        ]);

        $this->get('/?feed=active&lang=en')->assertOk()
            ->assertDontSeeText('No comments')
            ->assertSeeTextInOrder([
                'چرا وبلاگ‌های شخصی کمتر شده‌اند؟',
                'What happens when you type a URL into your browser?',
            ]);
    }

    public function test_pagination_keeps_the_feed_and_language(): void
    {
        $response = $this->get('/?feed=top&lang=en')->assertOk()
            ->assertSee('lang=en&amp;feed=top&amp;page=2', false);

        $this->assertSame(30, substr_count($response->getContent(), 'data-submission='));

        $secondPage = $this->get('/?feed=top&lang=en&page=2')->assertOk()
            ->assertSee('start="31"', false)
            ->assertSeeText('Page 2 of 2');

        $this->assertSame(6, substr_count($secondPage->getContent(), 'data-submission='));
    }

    public function test_empty_page_offers_a_localized_recovery_link(): void
    {
        $this->get('/?feed=ask&lang=fa&page=99')->assertOk()
            ->assertSeeText('در این صفحه مطلبی نیست.')
            ->assertSee('lang=fa&amp;feed=ask&amp;page=1', false);
    }
}
