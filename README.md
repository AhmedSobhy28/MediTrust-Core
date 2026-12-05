# MediTrust

Counterfeit-medicine check: scan the QR code on a drug box to see whether it is genuine. Includes an admin dashboard, scan alerts and a pharmacy map.

**Stack:** PHP (PDO / MySQL), JavaScript, html5-qrcode, Leaflet maps, a service worker (`sw.js`).


## Pages
- `index.php`, `login.php`, `signup.php`: public site and accounts
- `scan_result.php`, `scan_alert.php`: result of a QR scan and alerts
- `leaflet.php`: map
- `reminders.php`: medicine reminders
- `admin_dashboard.php`, `add_med.php`, `admin_process.php`: admin side
- `backend/`: database connection and QR verification

## Run locally
1. Install PHP 8+ and MySQL (for example XAMPP).
2. Create a database and import your tables.
3. Copy `backend/config.example.php` to `backend/config.php` and fill in the host, database, user and password. `config.php` is git-ignored and must never be committed.
4. Serve the folder with PHP (`php -S localhost:8000`) or place it in `htdocs`.

## Status
Working trial, not a production system.
