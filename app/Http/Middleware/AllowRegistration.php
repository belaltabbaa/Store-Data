<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AllowRegistration
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('auth.allow_registration'), 403, 'إنشاء حسابات الموظفين متاح من لوحة المدير.');

        return $next($request);
    }
}
