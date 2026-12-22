<?php

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\GuideItem;
use App\Models\User;
use App\Services\ContentImporter;
use Database\Seeders\GuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guides for students, business travellers and visitors; their admin screens; honesty rules.
 */
class GuidesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        app()->setLocale('en');
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    private function validGuide(array $override = []): array
    {
        $item = [
            'position' => 1,
            'heading_ar' => 'عنوان', 'heading_tr' => 'Başlık', 'heading_en' => 'Heading',
            'body_ar' => 'نص', 'body_tr' => 'Metin', 'body_en' => 'Text',
            'source_name' => 'TripMate', 'source_url' => '/route', 'verified_at' => '2026-12-06',
        ];

        return array_merge([
            'slug' => 'test-guide', 'audience' => 'visitor', 'sort' => 9,
            'title_ar' => 'دليل', 'title_tr' => 'Rehber', 'title_en' => 'Test guide',
            'summary_ar' => 'ملخص', 'summary_tr' => 'Özet', 'summary_en' => 'Summary',
            'items' => [$item],
        ], $override);
    }

    // ---------- Data ----------

    public function test_three_guides_with_five_to_eight_items_are_seeded(): void
    {
        $guides = Guide::withCount('items')->orderBy('sort')->get();

        $this->assertSame(['student', 'business', 'visitor'], $guides->pluck('slug')->all());
        foreach ($guides as $guide) {
            $this->assertGreaterThanOrEqual(5, $guide->items_count, $guide->slug);
            $this->assertLessThanOrEqual(8, $guide->items_count, $guide->slug);
        }
    }

    public function test_every_item_has_a_source_or_is_marked_needs_check(): void
    {
        foreach (GuideItem::all() as $item) {
            $this->assertTrue(filled($item->source_url) || $item->needs_check, "item {$item->id}: {$item->heading_en}");
            foreach (['ar', 'tr', 'en'] as $locale) {
                $this->assertNotSame('', trim($item->{"heading_{$locale}"}));
                $this->assertNotSame('', trim($item->{"body_{$locale}"}));
            }
            if ($item->isExternalSource()) {
                $this->assertStringStartsWith('https://', $item->source_url);
                $this->assertNotNull($item->verified_at, 'external facts need the date they were read');
            }
        }
    }

    public function test_guides_show_no_prices(): void
    {
        foreach (GuideItem::all() as $item) {
            foreach (['ar', 'tr', 'en'] as $locale) {
                $this->assertDoesNotMatchRegularExpression('/\d[\d.,]*\s*(TL|₺|lira|ليرة)/iu', $item->{"body_{$locale}"}.' '.$item->{"heading_{$locale}"}, "price in item {$item->id}");
            }
        }
    }

    public function test_internal_source_links_point_to_real_pages(): void
    {
        foreach (GuideItem::whereNotNull('source_url')->get()->reject->isExternalSource() as $item) {
            $path = parse_url($item->source_url, PHP_URL_PATH);
            $status = $this->get($item->source_url)->getStatusCode();
            $this->assertContains($status, [200, 302], "{$item->source_url} ({$path})");
        }
    }

    // ---------- Pages ----------

    public function test_guide_pages_in_three_languages(): void
    {
        foreach (['ar' => 'rtl', 'tr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);
            $index = $this->withSession(['locale' => $locale])->get('/guides')->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false);
            foreach (Guide::all() as $guide) {
                $index->assertSee($guide->t('title', $locale));
                $this->withSession(['locale' => $locale])->get('/guides/'.$guide->slug)->assertOk()
                    ->assertSee($guide->t('title', $locale))
                    ->assertSee(__('Source:'))
                    ->assertSee(__('These guides give no legal, immigration, medical or tax advice. Rules change: always check the official source.'));
            }
        }
    }

    public function test_items_show_their_source_and_check_date_or_not_checked(): void
    {
        $item = Guide::where('slug', 'student')->first()->items()->first();
        $this->get('/guides/student')->assertSee($item->source_url, false)->assertSee('Last checked: 6 December 2026');

        $item->update(['verified_at' => null, 'needs_check' => true]);
        $this->get('/guides/student')->assertSee('Not checked yet')->assertSee('Not confirmed yet');
    }

    public function test_unknown_guide_is_404(): void
    {
        $this->get('/guides/nope')->assertNotFound();
    }

    public function test_logged_in_users_own_guide_comes_first(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['traveler_type' => 'business'])->save();

        $this->actingAs($user)->get('/guides')->assertOk()->assertSeeInOrder(['Business travel guide', 'Student guide', 'Visitor and family guide']);
    }

    public function test_service_worker_keeps_the_guides_offline(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("'/guides'", $sw);
        foreach (Guide::pluck('slug') as $slug) {
            $this->assertStringContainsString("'/guides/{$slug}'", $sw);
        }
    }

    // ---------- Seeders ----------

    public function test_seeder_does_not_overwrite_admin_edits(): void
    {
        $guide = Guide::where('slug', 'student')->first();
        $guide->update(['title_en' => 'Edited by admin']);
        $guide->items()->first()->update(['body_en' => 'Edited body']);
        $count = GuideItem::count();

        $this->seed(GuideSeeder::class);

        $this->assertSame('Edited by admin', $guide->fresh()->title_en);
        $this->assertSame('Edited body', $guide->items()->first()->body_en);
        $this->assertSame($count, GuideItem::count());
    }

    public function test_seeder_adds_a_missing_guide_and_reset_restores_it(): void
    {
        Guide::where('slug', 'visitor')->delete();
        $this->seed(GuideSeeder::class);
        $this->assertTrue(Guide::where('slug', 'visitor')->exists());

        Guide::where('slug', 'student')->first()->update(['title_en' => 'Edited']);
        app(ContentImporter::class)->guides(overwrite: true);
        $this->assertSame('Student guide', Guide::where('slug', 'student')->first()->title_en);
    }

    // ---------- Admin ----------

    public function test_admin_guide_pages_are_404_for_guests_and_normal_users(): void
    {
        $guide = Guide::first();
        $user = User::factory()->create();
        $urls = ['/admin/guides', '/admin/guides/create', "/admin/guides/{$guide->slug}/edit"];

        foreach ($urls as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post('/admin/guides', $this->validGuide())->assertNotFound();
        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)->assertNotFound();
        }
        $this->actingAs($user)->delete("/admin/guides/{$guide->slug}")->assertNotFound();
        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        $this->assertTrue(Guide::whereKey($guide->id)->exists());
    }

    public function test_admin_creates_a_guide_with_items_and_blank_rows_are_ignored(): void
    {
        $data = $this->validGuide();
        $data['items'][] = ['position' => 2]; // an empty "new item" row

        $this->actingAs($this->admin)->post('/admin/guides', $data)->assertRedirect()->assertSessionHasNoErrors();

        $guide = Guide::where('slug', 'test-guide')->first();
        $this->assertNotNull($guide);
        $this->assertSame(1, $guide->items()->count());
        $this->get('/guides/test-guide')->assertOk()->assertSee('Test guide');
    }

    public function test_an_item_without_source_must_be_marked_needs_check(): void
    {
        $data = $this->validGuide();
        $data['items'][0]['source_url'] = '';

        $this->actingAs($this->admin)->post('/admin/guides', $data)->assertSessionHasErrors('items.0.source_url');

        $data['items'][0]['needs_check'] = '1';
        $this->actingAs($this->admin)->post('/admin/guides', $data)->assertSessionHasNoErrors();
    }

    public function test_source_links_must_be_https_or_internal(): void
    {
        $data = $this->validGuide();
        $data['items'][0]['source_url'] = 'javascript:alert(1)';
        $this->actingAs($this->admin)->post('/admin/guides', $data)->assertSessionHasErrors('items.0.source_url');

        $data['items'][0]['source_url'] = 'http://insecure.example.com';
        $this->actingAs($this->admin)->post('/admin/guides', $data)->assertSessionHasErrors('items.0.source_url');
    }

    public function test_admin_edits_adds_and_deletes_items(): void
    {
        $guide = Guide::where('slug', 'visitor')->first();
        $items = $guide->items()->get();
        $rows = $items->map(fn ($i) => $i->only(['id', 'position', 'source_name', 'source_url', 'heading_ar', 'heading_tr', 'heading_en', 'body_ar', 'body_tr', 'body_en']) + ['verified_at' => $i->verified_at?->format('Y-m-d')])->all();
        $rows[0]['heading_en'] = 'Changed heading';
        $rows[1]['delete'] = '1';
        $rows[] = $this->validGuide()['items'][0];

        $this->actingAs($this->admin)->put("/admin/guides/{$guide->slug}", $this->validGuide(['slug' => 'ignored', 'audience' => 'visitor', 'items' => $rows]))
            ->assertRedirect(route('admin.guides.edit', $guide))->assertSessionHasNoErrors();

        $guide->refresh();
        $this->assertSame('visitor', $guide->slug, 'the slug cannot change');
        $this->assertSame($items->count(), $guide->items()->count()); // −1 deleted, +1 added
        $this->assertSame('Changed heading', $guide->items()->whereKey($items[0]->id)->first()->heading_en);
        $this->assertFalse(GuideItem::whereKey($items[1]->id)->exists());
        $this->assertDatabaseHas('admin_actions', ['action' => 'update', 'subject_type' => 'guide', 'subject_id' => $guide->id]);
    }

    public function test_admin_cannot_change_items_of_another_guide(): void
    {
        $student = Guide::where('slug', 'student')->first();
        $foreign = $student->items()->first();
        $visitor = Guide::where('slug', 'visitor')->first();

        $row = $foreign->only(['id', 'position', 'source_name', 'source_url', 'heading_ar', 'heading_tr', 'body_ar', 'body_tr', 'body_en']) + ['heading_en' => 'Hijacked', 'delete' => '1'];
        $this->actingAs($this->admin)->put("/admin/guides/{$visitor->slug}", $this->validGuide(['items' => [$row]]));

        $this->assertTrue(GuideItem::whereKey($foreign->id)->exists());
        $this->assertNotSame('Hijacked', $foreign->fresh()->heading_en);
    }

    public function test_admin_deletes_a_guide_with_its_items(): void
    {
        $guide = Guide::where('slug', 'business')->first();
        $ids = $guide->items()->pluck('id');

        $this->actingAs($this->admin)->delete("/admin/guides/{$guide->slug}")->assertRedirect(route('admin.guides.index'));

        $this->assertFalse(Guide::whereKey($guide->id)->exists());
        $this->assertSame(0, GuideItem::whereIn('id', $ids)->count());
        $this->get('/guides/business')->assertNotFound();
    }
}
