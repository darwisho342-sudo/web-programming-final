# Course Commons

A student-to-student course marketplace for a local PHP and MySQL/MariaDB demonstration. A single account can publish a course and buy another student's course. Checkout is simulated.

## Run locally

1. Start XAMPP's MySQL module.
2. Import database/schema.sql in phpMyAdmin. If the database already exists, the script preserves its data.
3. From this project folder, run the following in PowerShell. Replace D:\xamp with your XAMPP installation folder if needed.

       & 'D:\xamp\php\php.exe' database/seed.php
       & 'D:\xamp\php\php.exe' -d upload_max_filesize=10M -d post_max_size=12M -S 127.0.0.1:8080 -t public

4. Open http://127.0.0.1:8080/ in a browser. Keep the PHP terminal running.

The development server exposes only public/. Uploaded materials live in storage/ and are served through a PHP access check. For Apache, set the document root to public/ before serving this project.

The PDO connection defaults to 127.0.0.1:3306, database course_marketplace, user root, and an empty password for local XAMPP. The PHP process can override settings with DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD.

## Demonstration

Both demo accounts use the password CourseDemo2026!.

- Seller: maya@example.test. Create a Java listing from Sell, upload a preview PDF or TXT, and add another material without making it a preview.
- Buyer: sam@example.test. Search by title, open the preview, and confirm the simulated purchase. Open the full material from My library.
- Sign out and back in to verify that the purchase persists. Opening the seller's edit URL as the buyer should return a 403.
- Maya can remove the listing from the catalog. Sam retains library access after purchase.

Each GitHub contributor can work on a feature branch and open a pull request from their own account.
