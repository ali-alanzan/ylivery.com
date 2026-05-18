<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StaticPage;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class StaticPageController extends Controller
{
    public function show(Request $request, string $slug): JsonResponse
    {
        $page = StaticPage::findBySlugOrFail($slug);
        $locale = $this->resolveLocale($request);

        return ApiResponse::success([
            'slug' => $page->slug,
            'title' => $page->getTranslation('title', $locale),
            'content' => $page->getTranslation('content', $locale),
            'updated_at' => $page->updated_at?->toIso8601String(),
        ]);
    }

    private function resolveLocale(Request $request): string
    {
        $availableLocales = ['en', 'ar'];
        $locale = $request->query('lang', config('app.locale'));

        if (! in_array($locale, $availableLocales, true)) {
            $locale = config('app.locale');
        }

        App::setLocale($locale);

        return $locale;
    }
}
