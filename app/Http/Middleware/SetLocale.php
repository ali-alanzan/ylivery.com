<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * Resolve locale from ?lang=xx or session('locale') and apply it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $availableLocales = ['en', 'ar'];

        $locale = $request->query('lang', session('locale', config('app.locale')));

        if (! in_array($locale, $availableLocales, true)) {
            $locale = config('app.locale');
        }

        if (session('locale') !== $locale) {
            session(['locale' => $locale]);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
