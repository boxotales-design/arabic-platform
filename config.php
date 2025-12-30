<?php
/**
 * config.php
 * Local (XAMPP) + Hostinger-ready config.
 *
 * ✅ Set DB_* for your environment
 * ✅ Set APP_URL to the exact URL of this project (no trailing slash)
 * ✅ Before going live, change CSRF_KEY to a long random string
 */

/* -----------------------------
   Database
------------------------------ */
// XAMPP (local):
//  - DB_USER = root
//  - DB_PASS = '' (empty)
define('DB_HOST', 'localhost');
define('DB_NAME', 'arabic_platform');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default is empty

/* -----------------------------
   App URL + Base path
------------------------------ */
// Local example:  http://localhost/arabic-platform
// Hostinger:      https://learn.yourdomain.com   (or https://yourdomain.com/subfolder)
define('APP_URL', 'http://localhost/arabic-platform');

// If installed in a subfolder (e.g. http://localhost/arabic-platform), BASE_PATH becomes /arabic-platform
$__p = parse_url(APP_URL, PHP_URL_PATH);
$__p = rtrim($__p ?? '', '/');
define('BASE_PATH', $__p === '' ? '' : $__p);

/* -----------------------------
   App
------------------------------ */
define('APP_NAME', 'Learn Arabic & Islamic Studies');
define('SUPPORT_EMAIL', 'support@localhost');

/* -----------------------------
   Sessions + CSRF
------------------------------ */
define('SESSION_NAME', 'laiss_sess');

// IMPORTANT: change to something long + random before going live
define('CSRF_KEY', 'change_this_to_a_long_random_string');

/* -----------------------------
   Bunny Stream (optional)
------------------------------ */
/**
 * Store lesson video_url as:
 *   bunny:VIDEO_ID
 * or:
 *   bunny:LIBRARY_ID:VIDEO_ID
 *
 * VIDEO_ID is the UUID from Bunny Stream.
 */
define('BUNNY_STREAM_LIBRARY_ID', '');    // e.g. '759'  (leave empty to disable Bunny helper)
define('BUNNY_EMBED_TOKEN_KEY', '');      // your Embed View Token key (optional)
define('BUNNY_EMBED_TOKEN_TTL', 900);     // seconds (15 minutes)

/* -----------------------------
   Lesson Comments (optional)
------------------------------ */
define('COMMENTS_ENABLED', true);
define('COMMENTS_REQUIRE_LOGIN', true);
define('COMMENTS_MAX_LEN', 800);           // max characters
define('COMMENTS_RATE_LIMIT_SECONDS', 30); // per user per lesson
