<?php

/*
 | Vercel entry point. The bundled SQLite database is read-only in the
 | deployment, so each server instance works on its own copy in /tmp.
 | Whatever a visitor enters lives in their own encrypted cookie (App\Support\Visitor).
 */
$db = '/tmp/blood-donors.sqlite';
if (! file_exists($db)) {
    copy(__DIR__.'/../database/blood-donors.sqlite', $db);
}

// The function lives at /api/index.php, which would make Laravel treat
// "/api" as the app's base path.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';

require __DIR__.'/../public/index.php';
