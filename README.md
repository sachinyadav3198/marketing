# Wood & Home — Multi-vendor furniture marketplace

A PHP 8+ and SQLite marketplace starter with public product browsing, vendor accounts, product uploads, customer inquiries and an administrator dashboard.

## Features

- Public furniture catalogue with search and category filter
- Separate vendor registration, login and dashboard
- Vendor dashboard limits product and inquiry views to the signed-in vendor
- Customer inquiries are routed to the vendor that owns the product
- Admin dashboard to review vendors, products and inquiries
- JPG, PNG and WEBP image uploads (maximum 5 MB)
- Password hashing with PHP's `password_hash()` and `password_verify()`
- CSRF tokens, hardened session cookies, security headers and basic login throttling

## Run locally with XAMPP (Windows)

1. Install XAMPP with PHP 8+.
2. Enable `pdo_sqlite`, `sqlite3` and `fileinfo` in PHP.
3. Copy this repository into `C:\xampp\htdocs\marketing\`.
4. Start Apache in XAMPP.
5. Visit `http://localhost/marketing/`.
6. Create the first administrator at `http://localhost/marketing/setup-admin.php`. Choose a unique password with at least 12 characters.
7. Vendors can register at `/vendor-register.php` and sign in at `/vendor-login.php`.

The first-admin setup page becomes unavailable after an administrator is created. There is no default admin password.

## Storage

The SQLite database is created at `data/store.sqlite`. Uploaded photos are stored in `uploads/`. Both folders must be writable by PHP. The included Apache access rules deny direct access to the database folder and block script execution in uploads.

Do not commit the live SQLite database, uploaded customer/vendor data, or credentials. The `.gitignore` file excludes these runtime files.

## Production checklist

- Deploy behind HTTPS and keep PHP/Apache patched.
- Confirm Apache applies the supplied `.htaccess` rules. Nginx needs equivalent rules configured separately.
- Prefer placing `data/` outside the public document root.
- Set least-privilege filesystem permissions and maintain encrypted backups.
- Configure email delivery, privacy/retention notices, monitoring and spam protection before accepting real customer data.
- Add vendor approval, product editing/deletion and inquiry status management before operating a production marketplace.

## Database note

This app currently uses SQLite. It is **not connected to Supabase**. The Supabase schema previously configured for the React marketing site is a different data model; connecting this PHP marketplace requires a separately designed migration and integration.

## Current limitations

Payments, email/SMS notifications, vendor approval, product editing/deletion and inquiry status updates are not included in this starter release.
