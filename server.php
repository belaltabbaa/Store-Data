<?php

// Router for the local PHP development server; public remains the document root.
$publicPath = __DIR__.DIRECTORY_SEPARATOR.'public';
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = realpath($publicPath.$uri);

if ($uri !== '/' && $file !== false && str_starts_with($file, $publicPath.DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}

require $publicPath.'/index.php';
