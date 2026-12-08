<?php
/* PHP 8.1+ compatibility: make failed queries return false (as this app
   expects) instead of throwing fatal exceptions like newer PHP does. */
mysqli_report(MYSQLI_REPORT_OFF);

/* =====================================================================
   DATABASE CONNECTION

   Credentials are NOT stored in this file. Copy config.sample.php to
   config.php and put your own values there (config.php is git-ignored),
   or set the DB_HOST / DB_USER / DB_PASS / DB_NAME environment variables.

   With neither of those, the app falls back to a local XAMPP setup:
   localhost / root / no password / cse370_project.
   ===================================================================== */

$cfg = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];

$servername = $cfg['host'] ?? (getenv('DB_HOST') ?: 'localhost');
$username   = $cfg['user'] ?? (getenv('DB_USER') ?: 'root');
$password   = $cfg['pass'] ?? (getenv('DB_PASS') ?: '');
$dbname     = $cfg['name'] ?? (getenv('DB_NAME') ?: 'cse370_project');

$conn = @new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    die("<div style='max-width:640px;margin:3rem auto;font-family:system-ui,sans-serif;line-height:1.6;color:#2c2130'>
        <h2>Database connection failed</h2>
        <p>The app cannot reach the database. Copy <code>config.sample.php</code> to
        <code>config.php</code> and fill in your host, username, password and database
        name, then reload this page.</p>
        <p style='color:#6b5f70;font-size:.9rem'>Make sure you have imported
        <code>project_group10.sql</code> (schema and seed data) into that database.</p>
    </div>");
}

// Full Unicode support (emoji, Bangla, etc.)
$conn->set_charset('utf8mb4');

// Keep PHP and MySQL on the same local timezone (the host runs in UTC, which made
// reminders look "in the future" and community times off by hours). Bangladesh = +06:00.
date_default_timezone_set('Asia/Dhaka');
$conn->query("SET time_zone = '+06:00'");
