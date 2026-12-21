<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', \PHP_URL_PATH) ?: '/';
$documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
$file = $documentRoot.$path;

// Let the built-in server serve real static files, including assets with extensions.
if ('/' !== $path && is_file($file)) {
    return false;
}

// Route extension URLs such as /en/city/1.json through the front controller.
$_SERVER['SCRIPT_FILENAME'] = $documentRoot.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $_SERVER['SCRIPT_FILENAME'];
