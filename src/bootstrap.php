<?php
/**
 * Shared bootstrap for every page.
 *
 * Sets the timezone, starts the session once, opens the database connection
 * and loads the CSRF and notification helpers. Pages should require this
 * file instead of touching config.php or starting sessions themselves.
 */
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';        // defines $conn
require_once __DIR__ . '/csrf.php';          // CSRF helpers
require_once __DIR__ . '/notifications.php'; // mail() wrapper
