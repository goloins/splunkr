# splunkr

A lightweight, easy-to-deploy link aggregator inspired by 2006-era Digg.

Current goal: preserve the old-school submission and voting vibe while keeping the stack simple (plain PHP + MySQL + Apache).

## Current Status

Implemented:
- Homepage feed (`homepage.php`) with story list + category links
- Category feed page (`category.php`) using `fetch_items($category)`
- Basic account creation and login pages (`register.php`, `login.php`)
- Session-based auth helpers (`auth.php`) and logout endpoint (`logout.php`)
- URL rewrites (`.htaccess`) for clean routes
- Baseline database schema (`schema.sql`)

Still missing / incomplete:
- Real story submission flow
- Item detail page with comment thread UI
- Vote endpoint that writes to `votes` and updates `submissions.votes`
- CSRF protection on auth and write actions
- Rate limiting and anti-spam controls
- Styling/JS for stronger 2006 Digg clone fidelity

## Quick Start

1. Create a MySQL database:
   - `CREATE DATABASE splunkr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. Import schema:
   - `mysql -u root -p splunkr < schema.sql`
3. Edit `config.php`:
   - Set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - Set `SITE_URL` to your local/base URL
4. Ensure Apache `mod_rewrite` is enabled and `.htaccess` overrides are allowed.
5. Open the site root and verify:
   - `/` homepage
   - `/category/technology`
   - `/register`
   - `/login`

## Route Map

- `/` -> `homepage.php`
- `/category/{slug}` -> `category.php?slug={slug}`
- `/register` -> `register.php`
- `/login` -> `login.php`
- `/logout` -> `logout.php`

## Security Notes

This is currently a lightweight baseline and not production-hardened yet.
Before production use, implement:
- CSRF tokens for all POST forms
- Brute-force protections for login
- Strong validation/sanitization around submission URLs/content
- Secure session settings (`httponly`, `secure`, `samesite`)

## Project Tracking

See `ROADMAP.md` for milestone planning and priority order.
