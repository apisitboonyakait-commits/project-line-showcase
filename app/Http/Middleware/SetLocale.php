<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /** @var array<int, string> */
    public const SUPPORTED = ['th', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('app.locale', 'th'));

        if ($request->boolean('visual_edit') && auth('admin')->check()) {
            $previewLang = (string) $request->query('visual_lang', '');
            if (in_array($previewLang, self::SUPPORTED, true)) {
                $locale = $previewLang;
            }
        }

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = 'th';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
