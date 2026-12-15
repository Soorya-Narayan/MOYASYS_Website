<?php
/**
 * Moyasys Controls — contact form settings.
 * Copy this file to config.php and fill in the real values on the server.
 * config.php must never be committed to Git or shared by email.
 */
return [
    // 'smtp' sends real email. 'log' only writes to the storage log (for testing).
    'transport' => 'smtp',

    'smtp' => [
        'host'     => 'email-smtp.me-central-1.amazonaws.com', // Amazon SES, Brevo or Microsoft 365 relay
        'port'     => 587,
        'secure'   => 'tls',          // 'tls' for port 587 (STARTTLS), 'ssl' for port 465
        'username' => 'SMTP_USERNAME',
        'password' => 'SMTP_PASSWORD',
    ],

    'from_email' => 'no-reply@moyasys.com',
    'from_name'  => 'Moyasys Controls Website',

    // Where each inquiry type is delivered. Separate several addresses with commas.
    'recipients' => [
        'expert'  => 'solutions@moyasys.com',
        'quote'   => 'solutions@moyasys.com',
        'general' => 'solutions@moyasys.com',
        'partner' => 'solutions@moyasys.com',
    ],

    // Send a bilingual acknowledgement email to the visitor.
    'auto_reply' => true,

    // Cloudflare Turnstile secret key (leave empty to disable during testing).
    'turnstile_secret' => '',

    // Spam controls
    'min_seconds'     => 3,     // reject forms submitted faster than a human could
    'rate_limit'      => 5,     // max submissions per IP...
    'rate_window_min' => 10,    // ...per this many minutes

    // Folder for the submission log and rate-limit data.
    // Best practice: a folder OUTSIDE the public web root, e.g. '/var/www/moyasys-data'.
    'storage_dir' => __DIR__ . '/storage',

    // Only accept posts coming from these sites (CSRF protection). Add staging URL while testing.
    'allowed_origins' => ['https://moyasys.com', 'https://www.moyasys.com'],
];
