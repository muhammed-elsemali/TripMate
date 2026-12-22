<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_complete_and_icons_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        foreach (['id', 'name', 'short_name', 'start_url', 'scope', 'display', 'theme_color', 'background_color', 'lang'] as $key) {
            $this->assertArrayHasKey($key, $manifest, "manifest is missing $key");
        }
        $this->assertSame('standalone', $manifest['display']);

        $purposes = array_column($manifest['icons'], 'purpose');
        $this->assertContains('maskable', $purposes);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_offline_page_and_layout_link_the_pwa_files(): void
    {
        $this->get('/offline')->assertOk();
        $this->get('/')
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('name="theme-color"', false);
    }

    public function test_service_worker_has_a_version_and_skips_admin(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertMatchesRegularExpression("/const CACHE_VERSION = 'tripmate-v\\d+';/", $sw);
        $this->assertStringContainsString("startsWith('/admin/')", $sw);
    }
}
