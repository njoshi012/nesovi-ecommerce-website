<?php
/**
 * NESOVI ACCESSORIES — SITE CONFIGURATION
 * ----------------------------------------
 * 1. Rename this file to config.php (remove ".sample")
 * 2. Fill in your real Hostinger MySQL credentials below (hPanel > Databases)
 * 3. Leave SHIPROCKET_* blank until you generate API credentials — the site
 *    works fine without them (orders are simply stored as "pending Shiprocket sync")
 *
 * IMPORTANT: This file must NEVER be committed to a public git repo or shared.
 * The .htaccess in this folder already blocks direct browser access to it.
 */

// ---------- DATABASE ----------
define('DB_HOST', 'localhost');           // Hostinger MySQL is almost always 'localhost'
define('DB_NAME', 'u000000000_nesovi');   // your database name from hPanel
define('DB_USER', 'u000000000_nesovi');   // your database user from hPanel
define('DB_PASS', 'REPLACE_WITH_YOUR_DB_PASSWORD');

// ---------- SITE ----------
define('SITE_NAME', 'Nesovi Accessories');
define('SITE_URL', 'https://nesovi.in');           // update if using a different domain/subdomain
define('SITE_EMAIL', 'hello@nesovi.in');           // where order notifications go
define('SITE_CURRENCY_SYMBOL', '₹');

// ---------- SHIPROCKET (fill in once your account/API access is ready) ----------
// Docs: https://apidocs.shiprocket.in/
define('SHIPROCKET_EMAIL', '');        // the email you log into Shiprocket with
define('SHIPROCKET_PASSWORD', '');     // Shiprocket API password (set in Shiprocket > Settings > API)
define('SHIPROCKET_PICKUP_LOCATION', ''); // the pickup location nickname set in Shiprocket

// ---------- SHIPPING (used until Shiprocket rate API is connected) ----------
define('FLAT_SHIPPING_FEE', 49);       // ₹49 flat shipping
define('FREE_SHIPPING_THRESHOLD', 799); // free shipping above this order value

// ---------- SECURITY ----------
// Generate a random 32+ character string for this (e.g. via a password manager)
define('APP_SECRET', 'REPLACE_WITH_A_LONG_RANDOM_SECRET_STRING');

// Force HTTPS + secure sessions
if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
    if (php_sapi_name() !== 'cli' && !empty($_SERVER['HTTP_HOST'])) {
        header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
        exit;
    }
}

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', 1);

// Hide PHP errors from visitors in production, log them instead
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
