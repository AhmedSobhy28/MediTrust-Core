# MediTrust

A graduation project about counterfeit medicine. You scan the QR code printed on a box and the site tells you whether that product is registered with us or not.

What it does:

- a patient signs up, scans a box, and gets a page saying if it is genuine or not
- if the code is not in the database you get a red warning page instead
- the leaflet for the medicine, in English or in Arabic if the admin translated it
- reminders for doses, with a browser notification while the page is open
- admin side: add a medicine, print the QR labels, and see the scans plus any code people scanned that we do not know
- a small map of pharmacies

Plain PHP and MySQL through PDO, html5-qrcode for the scanner, Leaflet for the map. No framework, no build step.

Running it locally:

1. PHP 8 and MySQL. XAMPP is fine.
2. Create a database, then import the schema: `mysql -u root -p meditrust < schema.sql`, or in phpMyAdmin pick the database and use Import -> `schema.sql`.
3. Copy `backend/config.example.php` to `backend/config.php` and put your database details in it.
4. Drop the folder in `htdocs`, or run `php -S localhost:8000`.
5. Sign up on the site once, then make that account the admin side:

   ```sql
   UPDATE users SET role = 'vip' WHERE email = 'you@example.com';
   ```

   `role = 'vip'` opens `admin_dashboard.php`, `add_med.php`, `medicines.php`, `qr_export.php` and `patients.php`. A patient is `role = 'user'`.

`backend/config.php` is in `.gitignore`, do not commit it.

## Database

`schema.sql` creates the seven tables the code uses:

| table | what is in it |
| --- | --- |
| `users` | patients and doctors; `role` is `user` or `vip` (the admin side) |
| `medicines` | the product record, the leaflet in English and Arabic, and the media link |
| `qr_codes` | one row per printed code; `qr_hash` is the value inside the QR |
| `scan_history` | every scan of a registered code, with IP and result |
| `unknown_scans` | codes that are not registered; these show on the admin dashboard |
| `reminders` | a patient's dose reminders |
| `reminder_sends` | one row per dose actually mailed, so the cron job cannot send it twice |

The schema was rebuilt from the queries in the PHP code, so it matches what the code reads and writes. If you add a column in the code, add it to `schema.sql` as well.
