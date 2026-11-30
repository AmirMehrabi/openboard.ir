<?php

namespace Tests\Feature;

use Tests\TestCase;

class PostPageTest extends TestCase
{
    public function test_feed_links_to_post_discussions(): void
    {
        $this->get('/?lang=en')->assertOk()
            ->assertSee('/item/1?lang=en#discussion', false)
            ->assertSee('/item/2?lang=en', false);
    }

    public function test_post_renders_source_and_nested_comments_without_a_database(): void
    {
        config(['session.driver' => 'database', 'database.default' => 'unavailable']);

        $this->get('/item/1?lang=en')->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('https://sqlite.org/whentouse.html', false)
            ->assertSee('id="comment-1-1-1"', false)
            ->assertSee('/item/1?lang=fa', false);
    }

    public function test_native_post_and_empty_discussion_have_distinct_states(): void
    {
        $this->get('/item/2')->assertOk()
            ->assertSee('lang="fa" dir="rtl"', false)
            ->assertSeeText('برای یک تیم کوچک');

        $this->get('/item/16?lang=en')->assertOk()
            ->assertSeeText('No comments yet.');

        $this->get('/item/999')->assertNotFound();
    }
}
