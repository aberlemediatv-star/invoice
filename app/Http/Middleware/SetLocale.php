<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Priority: session → user locale → Accept-Language → fallback.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales', ['en', 'de', 'th']);
        $fallback = config('app.fallback_locale', 'en');

        $locale = $request->session()->get('locale')
            ?? data_get($request->user(), 'locale')
            ?? data_get($request->user(), 'currentCompany.default_locale')
            ?? $this->localeFromAcceptHeader($request, $supported)
            ?? $fallback;

        if (! in_array($locale, $supported, true)) {
            $locale = $fallback;
        }

        app()->setLocale($locale);

        return $next($request);
    }

    /**
     * @param  array<int, string>  $supported
     */
    private function localeFromAcceptHeader(Request $request, array $supported): ?string
    {
        $accept = $request->header('Accept-Language');
        if (! $accept) {
            return null;
        }

        foreach (explode(',', $accept) as $part) {
            $tag = trim(explode(';', $part)[0] ?? '');
            if ($tag === '') {
                continue;
            }
            $tagNorm = str_replace('-', '_', strtolower($tag));
            $primary = strtolower(explode('-', str_replace('_', '-', $tag))[0]);

            foreach ($supported as $code) {
                $codeNorm = str_replace('-', '_', strtolower($code));
                if ($tagNorm === $codeNorm || strtolower($code) === strtolower($tag) || $primary === strtolower($code)) {
                    return $code;
                }
            }
        }

        return null;
    }
}
