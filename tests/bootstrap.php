<?php
/*
 * Test bootstrap: loads the app's helper libraries without a web server.
 * Integration tests connect to the database configured by the DB_* variables
 * (the Docker stack or the CI MySQL service, seeded from database/).
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Sessions in the CLI: no cookies, nothing sent to a browser.
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.cache_limiter', '');

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';

require_once __DIR__ . '/../php/config.php';
require_once __DIR__ . '/../php/lib/auth.php';
require_once __DIR__ . '/../php/lib/view.php';
require_once __DIR__ . '/../php/lib/uploads.php';
require_once __DIR__ . '/../php/lib/payments.php';

session_start();
