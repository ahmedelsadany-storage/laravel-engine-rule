<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocaleFromHeader
{
    public function handle(Request $request, Closure $next)
    {
        $ln = $request->header('ln') ?: $request->query('ln');
        if (is_string($ln) && in_array($ln, ['ar','en'], true)) {
            App::setLocale($ln);
        }
        return $next($request);
    }
}
