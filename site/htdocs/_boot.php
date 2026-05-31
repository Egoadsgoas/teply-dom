<?php
declare(strict_types=1);

function teply_dom_app_path(string $file): string
{
    $primary = dirname(__DIR__) . '/app/' . $file;
    if (is_file($primary)) {
        return $primary;
    }

    return __DIR__ . '/_app/' . $file;
}

require_once teply_dom_app_path('bootstrap.php');
