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
2. Create the tables yourself, there is no dump in the repo yet.
3. Copy `backend/config.example.php` to `backend/config.php` and put your database details in it.
4. Drop the folder in `htdocs`, or run `php -S localhost:8000`.

`backend/config.php` is in `.gitignore`, do not commit it.
