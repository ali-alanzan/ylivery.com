<?php

namespace Tests\Feature;

use App\Models\StaticPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaticPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StaticPageSeeder::class);
    }

    public function test_public_api_returns_privacy_policy_without_auth(): void
    {
        $response = $this->getJson('/api/pages/privacy-policy?lang=en');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.slug', StaticPage::SLUG_PRIVACY_POLICY)
            ->assertJsonPath('data.title', 'Privacy Policy')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['slug', 'title', 'content', 'updated_at'],
            ]);
    }

    public function test_public_api_returns_about_page_in_arabic(): void
    {
        $response = $this->getJson('/api/pages/about?lang=ar');

        $response->assertOk()
            ->assertJsonPath('data.slug', StaticPage::SLUG_ABOUT)
            ->assertJsonPath('data.title', 'من نحن');
    }

    public function test_api_returns_not_found_for_unknown_slug(): void
    {
        $this->getJson('/api/pages/terms')->assertNotFound();
    }

    public function test_admin_can_update_static_page(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-static-pages@test.local',
            'phone' => '05000009902',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $page = StaticPage::findBySlugOrFail(StaticPage::SLUG_ABOUT);

        $response = $this->actingAs($admin)->put(route('admin.static-pages.update', $page), [
            'title' => [
                'en' => 'About Ylivery',
                'ar' => 'عن يليفري',
            ],
            'content' => [
                'en' => '<p>English about content</p>',
                'ar' => '<p>محتوى عربي</p>',
            ],
        ]);

        $response->assertRedirect(route('admin.static-pages.index'));

        $page->refresh();

        $this->assertSame('About Ylivery', $page->getTranslation('title', 'en'));
        $this->assertSame('<p>English about content</p>', $page->getTranslation('content', 'en'));
    }

    public function test_guest_cannot_access_dashboard_static_pages(): void
    {
        $this->get(route('admin.static-pages.index'))->assertRedirect();
    }
}
