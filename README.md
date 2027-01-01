# gastonkrabansky.fr

My personal website, developed with PHP and hosted on a shared hosting platform.
The website showcases my portfolio, skills, and projects, allowing visitors to learn more about my work and background.
It is designed to be responsive and user-friendly, providing visitors with an engaging experience across different devices.

## Features
- Portfolio showcase
- Skills and expertise section
- Projects and case studies
- Contact form with hCaptcha, database-backed admin inbox, and reusable notifications
- Built-in, self-hosted audience analytics with a cookie banner, campaigns, short links and QR codes
- Responsive design for mobile and desktop users

## Installation
To set up the website on your own server, follow these steps:
1. Ensure that your server supports PHP 8+ with PDO MySQL and Apache `mod_rewrite`.
2. Clone the repository to your local machine:
   ```bash
   git clone https://github.com/gastonkrabansky/gastonkrabansky.fr.git
   ```
3. Upload the files to your web server using FTP or any other preferred method.
4. Create an empty MySQL database, then import the whole schema (site, inbox, notifications and analytics) with a single file:
   ```bash
   mysql -u DB_USER -p DB_NAME < database.sql
   ```
   With phpMyAdmin, use *Import* and select `database.sql`. The file can be replayed safely: existing tables are kept.
   The admin account is not created by default. Generate a password hash:
   ```bash
   php -r "echo password_hash('your_password', PASSWORD_ARGON2ID);"
   ```
   Then insert your user (or uncomment the last line of `database.sql` before importing):
   ```sql
   INSERT INTO `users` (`username`, `password`) VALUES ('admin', 'PASTE_THE_HASH_HERE');
   ```
5. Copy the `.env.example` file to `.env`, update the database credentials, and set the hCaptcha site key and secret key. The contact form uses hCaptcha verification directly and stores submissions in `contact_messages`; it creates a separate notification for each admin user in `users`.
6. Configure the web server document root to this repository directory, enable Apache `mod_rewrite`, and allow `.htaccess` overrides. Existing files such as assets are served directly; application routes are dispatched through `index.php`.

There is no automatic migration: if a table is missing, the admin pages show a "database not configured" message. Re-import `database.sql` to fix it.

## Analytics (built-in, self-hosted)
First-party audience measurement, with no third-party script. Everything is managed from **Admin › Statistiques**.

- **Database**: the `analytics_*` tables are created by `database.sql`.
- **Optional `.env` variables**:
  - `ANALYTICS_SALT`: secret used to hash visitors (derived from the DB credentials if absent).
  - `ANALYTICS_TRUST_PROXY=1`: read the real visitor IP from proxy headers. The same can be done from the settings page with the *Site derrière Cloudflare* switch.
  - `APP_URL`, `ANALYTICS_ALLOWED_HOSTS`: canonical URL and accepted hosts for tracked links and QR codes.
- **Geolocation** (country / region / city), IP addresses are never stored:
  - Behind **Cloudflare**: turn on *Site derrière Cloudflare* in the analytics settings (off by default, so local setups ignore those headers), then enable *Network › IP Geolocation* (country) and the Managed Transform *Add visitor location headers* (city and region). *Admin › Statistiques › Mesure & vie privée* shows a live diagnostic.
  - Otherwise, drop a `.mmdb` database (DB-IP *City Lite* or GeoLite2) in `content/analytics/geo/`. No library needed.
- **Cookie banner**: enabled by default (`gk_consent`). The visitor cookie `gk_vid` is only set after acceptance; a refusal stops full tracking, clears the current session and keeps only anonymous counts. A small cookie icon stays available on every page. The behaviour before a choice is set in the settings (`collect`, `anonymous` or `none`).
- **Campaigns**: short links `/go/{slug}`, UTM builder and QR codes (SVG/PNG) under *Statistiques › Campagnes*.
- **Custom events**: add `data-track="event_name"` to an element, or call `GKTrack` from JavaScript.

## Help and Support
If you encounter any issues or need assistance,
please feel free to reach out via the contact form on the website or open an issue in the GitHub repository.
I will do my best to respond promptly and provide the necessary support.
