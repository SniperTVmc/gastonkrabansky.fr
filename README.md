# gastonkrabansky.fr

My personal website, developed in native PHP (no framework) and hosted on a shared hosting platform.
The website showcases my portfolio, skills, and projects, allowing visitors to learn more about my work and background.
It is designed to be responsive and user-friendly, providing visitors with an engaging experience across different devices.

## Features
- Portfolio showcase: skills, projects and case studies, school and professional experiences, downloadable CV
- BTS SIO section (E5 exam): presentation, réalisations mapped to the official skills framework, and technology watch (veilles)
- Admin panel with a block-based editor to manage projects, experiences, réalisations and veilles (JSON content, no database needed for pages)
- Contact form with hCaptcha, CSRF protection, honeypot, database-backed admin inbox (read/unread, search, deletion) and reusable notifications
- Built-in, self-hosted audience analytics with a cookie banner, campaigns, short links and QR codes
- Hidden easter egg (firefly journal, ambient sound, scroll trail), fully configurable from the admin panel
- SEO: per-page metadata, Open Graph / X cards, JSON-LD structured data, dynamic `sitemap.xml`, `robots.txt`, `llms.txt` and `humans.txt`
- Legal pages (legal notice, privacy policy, cookie policy) matching the data actually processed
- Security: strict HTTP headers and CSP, hardened session cookies, CSRF tokens on every form, login brute-force protection, Argon2id password hashing
- Responsive design for mobile, tablet and desktop users

## Installation
To set up the website on your own server, follow these steps:
1. Ensure that your server supports PHP 8.0+ (with Argon2id support, PDO MySQL and `mbstring`) and Apache with `mod_rewrite` (`mod_headers`, `mod_expires` and `mod_deflate` are recommended).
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
5. Copy the `.env.example` file to `.env`, then set:
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`: database credentials;
   - `HCAPTCHA_SITE_KEY`, `HCAPTCHA_SECRET_KEY`: hCaptcha keys (the contact form stays disabled until both are set).

   The contact form stores submissions in `contact_messages` and creates a separate notification for each admin user in `users`.
6. Make the `content/` directory (and its sub-folders) writable by PHP: the admin panel saves projects, experiences, réalisations, veilles and easter egg settings there as JSON files, and the analytics cache is written to `content/analytics/cache/`.
7. Configure the web server document root to this repository directory, enable Apache `mod_rewrite`, and allow `.htaccess` overrides. Existing files such as assets are served directly; application routes (including `/sitemap.xml`) are dispatched through `index.php`.
8. If you deploy under another domain, update the canonical URL in `app/config/seo.php`, `app/services/sitemap.php`, `robots.txt`, `llms.txt` and the redirect rules at the top of `.htaccess`.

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
- **Consent-exempt audience measurement (CNIL)**: with the default `collect` mode, tracking is on by default, including the visitor cookie `gk_vid` (13 months, never extended). The banner (`gk_consent`) only informs and offers an opt-out: objecting deletes `gk_vid`/`gk_sid` and erases the related sessions server-side. IP addresses are never stored; the daily fingerprint uses a random salt rotated every day. Raw data are purged daily (max 25 months). Switch to `anonymous` or `none` if you add features that fall outside the exemption.
- **Campaigns**: short links `/go/{slug}`, UTM builder and QR codes (SVG/PNG) under *Statistiques › Campagnes*.
- **Custom events**: add `data-track="event_name"` to an element, or call `GKTrack` from JavaScript.

## Use of AI
This project is openly **vibe coded**: it was built with the help of AI assistants.
- The initial base of the website was created with **Gemini**.
- The latest major updates (admin panel, analytics, security, SEO, responsive and legal compliance work) were made with **Claude Sonnet 5.5**.

AI was used as a development assistant: I remain responsible for the code and the content published on the website.

## License
This project is licensed under the **GNU General Public License v3.0**. See the [LICENSE](LICENSE) file for details.
The personal content (texts, CV, photos) remains my property and is not covered by this license.

## Help and Support
If you encounter any issues or need assistance,
please feel free to reach out via the contact form on the website or open an issue in the GitHub repository.
I will do my best to respond promptly and provide the necessary support.
