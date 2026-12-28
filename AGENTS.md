# Project rules

This is the canonical source of project instructions. Tool-specific instruction files should point here and add only genuinely tool-specific guidance.

## Stack and structure

- Native PHP (the source uses PHP 8.5 syntax), vanilla JavaScript/CSS, JSON-backed content, MySQL via PDO, and Apache routing in `.htaccess`.
- `index.php` is the entry point; `.htaccess` maps clean URLs to fixed route keys. MVC controllers, models, layouts, and partials live in `app/`; `pages/` and `includes/loaders/` retain transitional legacy code. JSON content is in `content/`, shared infrastructure in `includes/`, and frontend assets in `assets/`.
- Preserve clean URLs, asset paths, and the shared SEO flow through `includes/header.php` and `includes/seo.php` while migrating legacy routes.

## Safe, scoped changes

- Make the smallest change that meets the request; preserve unrelated work and avoid unnecessary dependencies.
- Save tokens: do not read all of `content/` or `pages/admin/stats/` unless the task targets that area. When a content structure matters, inspect one representative JSON file per needed content type.
- Never add secrets, credentials, or machine-specific paths to tracked files. Use `.env` for local values and placeholders only in `.env.example`.
- Use PDO prepared statements for all database values. Escape output for its context; validate URL schemes before rendering URLs.
- Validate IDs against the expected format before database lookups or file access; never use unchecked input to construct a path.
- Require CSRF protection on state-changing admin requests. Harden sessions with strict mode, secure cookie attributes, and session-ID rotation after authentication or privilege changes; retain authorization checks.
- Analytics collection must respect explicit consent: do not start or send non-essential tracking before consent, and honor rejection or withdrawal.

## Verification

Run `git diff --check`. For each changed PHP file, run `php -l <changed-file.php>` from the repository root. Run an existing targeted test command when one covers the change; do not claim checks that were not run.

## Site metadata

Update `sitemap.xml` when public indexable routes are added, removed, or renamed; update `robots.txt` only when crawler access policy or the sitemap location changes. Keep `llms.txt` aligned with public pages and their summaries, and update `humans.txt` when its site/team credits or technology details change. Do not update these files for unrelated implementation changes.
