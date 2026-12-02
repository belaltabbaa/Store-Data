<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

class LocalCsrfProtection extends ValidateCsrfToken
{
    // Forms use @csrf. Do not overwrite another localhost app's XSRF-TOKEN cookie.
    protected $addHttpCookie = false;
}
