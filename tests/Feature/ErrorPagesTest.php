<?php

namespace Tests\Feature;

use Illuminate\Foundation\ViteManifestNotFoundException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_missing_pages_use_openboard_branding_in_both_languages(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('lang="fa" dir="rtl"', false)
            ->assertSee('/brand/openboard.svg')
            ->assertSeeText('صفحه پیدا نشد');

        $this->get('/no-such-page?lang=en')
            ->assertNotFound()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSeeText('Page not found')
            ->assertSee('href="/?lang=en"', false);
    }

    public function test_error_page_preserves_http_status_and_retry_header(): void
    {
        Route::get('/test-rate-limit', fn () => abort(429, 'Private exception detail', ['Retry-After' => '45']));

        $this->get('/test-rate-limit?lang=en')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '45')
            ->assertSeeText('Too many requests')
            ->assertDontSee('Private exception detail');

        $this->post('/test-rate-limit?lang=en')
            ->assertStatus(405)
            ->assertSeeText('Action unavailable');
    }

    public function test_server_error_falls_back_if_the_frontend_build_is_missing(): void
    {
        config(['app.debug' => false]);
        Vite::shouldReceive('asset')->once()->with('resources/css/app.css')
            ->andThrow(new ViteManifestNotFoundException('Missing build manifest'));
        Route::get('/test-server-error', fn () => throw new RuntimeException('Private server detail'));

        $this->get('/test-server-error?lang=en')
            ->assertInternalServerError()
            ->assertSeeText('Something went wrong')
            ->assertDontSee('Private server detail')
            ->assertDontSee('Missing build manifest');
    }

    public function test_json_errors_keep_their_original_format(): void
    {
        $this->getJson('/no-such-page')
            ->assertNotFound()
            ->assertJsonStructure(['message'])
            ->assertDontSee('<html', false);
    }
}
