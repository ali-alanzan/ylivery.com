<?php

namespace Database\Seeders;

use App\Models\StaticPage;
use Illuminate\Database\Seeder;

class StaticPageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = [
            [
                'slug' => StaticPage::SLUG_PRIVACY_POLICY,
                'title' => [
                    'en' => 'Privacy Policy',
                    'ar' => 'سياسة الخصوصية',
                ],
                'content' => [
                    'en' => '<p>Update this privacy policy content from the admin dashboard.</p>',
                    'ar' => '<p>قم بتحديث محتوى سياسة الخصوصية من لوحة التحكم.</p>',
                ],
            ],
            [
                'slug' => StaticPage::SLUG_ABOUT,
                'title' => [
                    'en' => 'About Us',
                    'ar' => 'من نحن',
                ],
                'content' => [
                    'en' => '<p>Update this about page content from the admin dashboard.</p>',
                    'ar' => '<p>قم بتحديث محتوى صفحة من نحن من لوحة التحكم.</p>',
                ],
            ],
        ];

        foreach ($pages as $page) {
            StaticPage::query()->updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'content' => $page['content'],
                ],
            );
        }
    }
}
