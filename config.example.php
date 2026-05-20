<?php
// ============================================================
//  ParkFlow AI - Configuration Template
//  Copy this file to config.php and fill in your values.
// ============================================================

// ----- Application -----
define('APP_NAME',     'ParkFlow AI');
define('APP_CURRENCY', '$');

// ----- Database -----
define('DB_HOST',      'localhost');
define('DB_USER',      'root');       // Your MySQL username
define('DB_PASS',      '');           // Your MySQL password
define('DB_NAME',      'smart_parking');

// ----- Gemini AI (optional) -----
// Get a free key at https://aistudio.google.com/app/apikey
define('GEMINI_API_KEY', '');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent');

// ----- Reservation Grace Period (minutes) -----
define('RESERVATION_GRACE_PERIOD', 15);
?>
