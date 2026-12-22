<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sharing through an https tunnel (see README → "Share for testing").
 */
class ShareTunnelTest extends TestCase
{
    use RefreshDatabase;

    private array $tunnelHeaders = [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'example-test.trycloudflare.com',
        'X-Forwarded-Port' => '443',
    ];

    public function test_links_and_assets_use_https_behind_the_local_tunnel(): void
    {
        $html = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/', $this->tunnelHeaders)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="https://example-test.trycloudflare.com/css/app.css', $html);
        $this->assertStringContainsString('href="https://example-test.trycloudflare.com/manifest.webmanifest"', $html);
        $this->assertStringContainsString('href="https://example-test.trycloudflare.com/places"', $html);
        $this->assertStringNotContainsString('http://localhost', $html);
    }

    public function test_forwarded_headers_from_other_computers_are_ignored(): void
    {
        // Someone on the internet sending fake headers directly must NOT change our links.
        $html = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get('/', $this->tunnelHeaders)
            ->getContent();

        $this->assertStringNotContainsString('trycloudflare.com', $html);
    }
}
