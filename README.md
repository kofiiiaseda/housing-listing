# Ronnie Daisy Studios – Multimedia Website Project

Ronnie Daisy Studios is a fictional art and design studio in East Legon, Accra, Ghana. The project is a full multimedia website built with plain **HTML5, CSS3, vanilla JavaScript, native PHP 8 (PDO) and MySQL/MariaDB**. It uses no CMS and no framework.

## Folder layout

| Folder | What it holds |
| --- | --- |
| `site/` | The website. Copy this folder into `htdocs`. |
| `site/admin/` | Admin and staff dashboard (CRUD, reports, charts) |
| `site/includes/` | Config, database connection, helpers, authentication, header and footer |
| `site/assets/` | CSS, JavaScript, fonts, logo files, Chart.js (vendor) |
| `site/uploads/` | Images, banners, flyer, audio ad, promo video and user uploads |
| `database/` | `database.sql` (schema + seed data), `schema.sql`, `seed.sql`, ERD image |
| `media/` | Source files for every media item (raw images, ImageMagick script, SVG logos, banners, flyer, brand guide, audio and video scripts) |
| `planning/` | Sitemap, architecture diagram and wireframes |
| `docs/` | Project documentation and code explanation (DOCX and PDF) |
| `presentation/` | PowerPoint defence slides |
| `testing/` | Test scripts and results |
| `screenshots/` | Page screenshots, desktop (1440 px) and mobile (390 px) |

## Install on Windows 11 with XAMPP

1. Download XAMPP for Windows (PHP 8.1 or newer) from https://www.apachefriends.org and install it to `C:\xampp`.
2. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
3. Copy the `site` folder to `C:\xampp\htdocs\` and rename it to `ronnie-daisy-studios`. You should end up with `C:\xampp\htdocs\ronnie-daisy-studios\index.php`.
4. Open http://localhost/phpmyadmin in your browser.
5. Click the **Import** tab, choose `database/database.sql`, then click **Import** at the bottom. This creates the `ronnie_daisy_studios` database with 13 tables and demo data.
6. Open http://localhost/ronnie-daisy-studios/ to see the website.

### Database settings

The default settings in `site/includes/config.php` match a fresh XAMPP install:

| Setting | Value |
| --- | --- |
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `ronnie_daisy_studios` |
| User | `root` |
| Password | *(empty)* |

If your MySQL root user has a password, change the `DB_PASS` default in `config.php`. The same settings can also be supplied as environment variables (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).

### Upload limits (optional)

The site accepts uploads of up to 8 MB. XAMPP already allows this by default (`upload_max_filesize=40M`, `post_max_size=40M`). If you changed these values, open `C:\xampp\php\php.ini`, make sure both are at least `10M`, and restart Apache.

### Make sure these PHP extensions are on

`pdo_mysql`, `fileinfo`, `mbstring` and `gd` are enabled in XAMPP by default. If an upload fails with a fileinfo error, remove the `;` in front of `extension=fileinfo` in `php.ini` and restart Apache.

## Demo logins

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@ronniedaisy.studio | Admin@123 |
| Staff | staff@ronniedaisy.studio | Staff@123 |
| Customer | ama@example.com | Customer@123 |

All other seeded customers also use `Customer@123`. Admin and staff land on `/admin/` after logging in. Customers land on their profile page.

## Main features

- 11 public pages: Home, About, Services, Service details, Gallery, News, News article, FAQ, Contact, Register, Login. Plus a customer Profile.
- JavaScript: hero slider, gallery lightbox and filter, FAQ accordion and live search, form validation, password strength meter and show/hide, character counters, profile tabs, count-up stats, upload preview, back-to-top button, copy-link button, Chart.js charts.
- PHP: registration and login, sessions, a "remember me" cookie (selector/validator tokens), three roles (admin, staff, customer), full CRUD, file uploads, search, filters, pagination, profile editing, bookings, reviews, reports and CSV export.
- Security: `password_hash`/`password_verify`, PDO prepared statements, CSRF tokens on every form, output escaping with `htmlspecialchars`, MIME and size checks on uploads, session ID regeneration at login, login lockout after 5 failed attempts, and protective `.htaccess` files.

## Running without XAMPP (optional)

```
mysql -u root -p < database/database.sql
cd site
php -S 127.0.0.1:8080 -t .
```

Then open http://127.0.0.1:8080/.

## Hosting

The site has not been deployed. The recommended free host is **InfinityFree** (PHP 8.4, MySQL 8 / MariaDB 11.4, 5 GB disk, free SSL, no ads). The documentation explains the steps. The site also respects InfinityFree's limits: the web promo video is 7.4 MB, under the 10 MB per-file limit, and every PHP file is under 1 MB.
