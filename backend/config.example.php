<?php
// Copy this file to backend/config.php on the server and fill in the real values.
// backend/config.php is listed in .gitignore and must never be committed.
return [
    'host'     => 'your-database-host',
    'dbname'   => 'your-database-name',
    'username' => 'your-database-user',
    'password' => 'your-database-password',

    // Reminder emails, sent through Brevo over HTTPS (port 443).
    // Leave brevo_key empty and backend/send_reminders.php stays switched off:
    // it answers 503 with the reason instead of sending nothing quietly.
    'brevo_key'   => '',
    'mail_from'   => '',            // a sender address verified in Brevo
    'mail_from_name' => 'MediTrust',

    // The long random string the cron URL must carry: send_reminders.php?key=...
    // Leave it empty and the endpoint refuses every request.
    'cron_key' => '',

    // How often the pinger runs, in minutes. The email goes out ten minutes
    // before the dose, and the window is this wide, so 5 means it arrives
    // between 5 and 10 minutes early. Keep it equal to the cron-job.org interval.
    'cron_interval_min' => 5,
];
