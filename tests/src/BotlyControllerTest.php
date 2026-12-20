<?php

declare(strict_types=1);

use Awcodes\Botly\Models\Botly;
use Illuminate\Support\Facades\Route;

it('serves robots.txt at the correct url', function (): void {
    $response = $this->get('/robots.txt');

    $response->assertStatus(200);
});

it('returns a text/plain content type', function (): void {
    $response = $this->get('/robots.txt');

    $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
});

it('returns robots.txt content from the database', function (): void {
    Botly::factory()->create([
        'rules' => [
            ['user_agent' => '*', 'directive' => 'Disallow', 'path' => '/private'],
        ],
        'sitemaps' => ['https://example.com/sitemap.xml'],
        'ai_crawlers' => [],
    ]);

    $response = $this->get('/robots.txt');

    $response->assertStatus(200)
        ->assertSee('User-agent: *')
        ->assertSee('Disallow: /private')
        ->assertSee('Sitemap: https://example.com/sitemap.xml');
});

it('returns an empty body when there is no data', function (): void {
    $response = $this->get('/robots.txt');

    $response->assertStatus(200);
    expect(trim($response->content()))->toBe('');
});

it('serves robots.txt on the configured domain', function (): void {
    config()->set('botly.route.domain', 'example.test');
    require __DIR__ . '/../../routes/web.php';

    Route::domain('example.test')->group(function (): void {
        Route::get('/{slug}', fn (string $slug): string => 'page')->name('page');
    });

    Botly::factory()->create([
        'rules' => [
            ['user_agent' => '*', 'directive' => 'Disallow', 'path' => '/private'],
        ],
        'sitemaps' => [],
        'ai_crawlers' => [],
    ]);

    $this->get('http://example.test/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /private');
});
