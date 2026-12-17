# Course Commons

A student-to-student course marketplace for a local PHP and MySQL/MariaDB demonstration. A single account can publish a course and buy another student's course. Checkout is simulated.

[GitHub repository](https://github.com/darwisho342-sudo/web-programming-final)

## Technology

PHP renders the HTML in src/view.php. Shared CSS is in public/css/app.css. Page-specific styles are in public/css/, with filenames that match the page routes. The seller dashboard uses public/app.js for the description character count, upload-size feedback, and removal confirmations. MySQL or MariaDB stores the data.

## Run locally

1. Start XAMPP's MySQL module.
2. Import database/schema.sql in phpMyAdmin. If the database already exists, the script preserves its data.
3. From this project folder, run the following in PowerShell. Replace D:\xamp with your XAMPP installation folder if needed.

       & 'D:\xamp\php\php.exe' database/seed.php
       & 'D:\xamp\php\php.exe' -d upload_max_filesize=10M -d post_max_size=12M -S 127.0.0.1:8080 -t public

4. Open http://127.0.0.1:8080/ in a browser. Keep the PHP terminal running.

The development server exposes only public/. Uploaded materials live in storage/ and are served through a PHP access check. For Apache, set the document root to public/ before serving this project.

The PDO connection defaults to 127.0.0.1:3306, database course_marketplace, user root, and an empty password for local XAMPP. The PHP process can override settings with DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD.

## Update an existing database

If you already have a local database, run the migration after updating the source, then refresh the demo data. Existing courses and purchases are preserved. Fresh installs already have the current schema.

```powershell
& 'D:\xamp\php\php.exe' database/migrate.php
& 'D:\xamp\php\php.exe' database/seed.php
```

## Course outlines and progress

In the seller editor, enter a section and a position for each uploaded lesson. Matching section names group lessons together. Lower positions come first, and the first lesson’s position determines where its section appears.

After checkout, open a course from My library to mark lessons complete. Continue learning jumps to the next unfinished lesson. In the catalog, Has video preview can be combined with subject, search, and sorting.

## Local admin account

Run the migration before using an admin account on an existing database. To create an admin, run the CLI command below with the username and a local demo email address. It prints the generated password once. Sign in using the username and password to open the admin dashboard.

```powershell
& 'D:\xamp\php\php.exe' database/create-admin.php 'your admin name' 'admin@example.test'
```

## Demonstration

The demo accounts use the password CourseDemo2026!. Maya and Nora have sample listings. Some courses include free YouTube previews credited to their publishers. Watching the videos requires an internet connection. The exercise and practice-note files are served locally.

- Seller: maya@example.test. Create a Java listing from Sell and choose Save draft. Upload a preview PDF or TXT and a separate practice exercise or MP4 as a private material. Open Preview draft to check the listing, then choose Publish.
- Buyer: sam@example.test. Search by title or subject, try sorting by price, open the preview, and confirm the simulated purchase. Open the full material from My library.
- Sign out and back in to verify that the purchase persists. Opening the seller's edit URL as the buyer should return a 403.
- Maya can remove the listing from the catalog. Sam retains library access after purchase.

Each GitHub contributor can work on a feature branch and open a pull request from their own account.
