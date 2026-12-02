<?php

// 1. Ensure writable /tmp storage directories on Vercel's read-only filesystem
$tmpDirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/logs',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// 2. Zero-config SQLite demo fallback when no external cloud DB_HOST is configured in Vercel
$dbHost = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? ($_SERVER['DB_HOST'] ?? ''));
if ($dbHost === '') {
    $bundledSqlite = __DIR__ . '/../database/vercel_demo.sqlite';
    $tmpSqlite = '/tmp/database.sqlite';

    if (file_exists($bundledSqlite) && !file_exists($tmpSqlite)) {
        @copy($bundledSqlite, $tmpSqlite);
    }

    putenv('DB_CONNECTION=sqlite');
    putenv("DB_DATABASE={$tmpSqlite}");
    $_ENV['DB_CONNECTION'] = 'sqlite';
    $_ENV['DB_DATABASE'] = $tmpSqlite;
    $_SERVER['DB_CONNECTION'] = 'sqlite';
    $_SERVER['DB_DATABASE'] = $tmpSqlite;
}

define('LARAVEL_START', microtime(true));

require __DIR__ . '/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

$app->handleRequest(\Illuminate\Http\Request::capture());
