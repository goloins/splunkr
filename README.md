# splunkr

A lightweight, easy-to-deploy link aggregator inspired by 2006-era Digg.

Current goal: preserve the old-school submission and voting vibe while keeping the stack simple (plain PHP + MySQL + Apache).

## Current Status

Implemented:
- Homepage, category, upcoming, item detail, and saved-stories pages
- Registration/login/logout with session auth and CSRF protection
- Invite-only registration with an admin toggle for public signup
- Monthly user invite codes plus admin-generated invite codes
- Story submit flow, comments, and voting (`vibe`) endpoints
- RSS feeds: site-wide, per-category, and per-user
- User profile pages (`/users/{username}`)
- Admin panel (`/admin/<action>`) with moderation tooling
- Moderation queues (`mod` and `suspicious`) with review workflows
- Anti-abuse controls: rate limit, domain cooldown, bot rules, user/IP/domain bans
- Search with operators: `-word`, `user:`, `cat:`, `before:`

Still open:
- Login attempt throttling
- Optional email verification
- Category side rail/date-range filters
- Extended moderation queue actions (future improvements)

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
   - `/upcoming`
   - `/item/{id}`
   - `/saved`
   - `/users/{username}`
   - `/register`
   - `/login`
   - `/admin` (admin users only)

## Route Map

- `/` -> `homepage.php`
- `/category/{slug}` -> `category.php?slug={slug}`
- `/upcoming` -> `upcoming.php`
- `/item/{id}` -> `item.php?id={id}`
- `/vote/{id}` -> `vote.php?id={id}`
- `/save/{id}` -> `save.php?id={id}`
- `/saved` -> `saved.php`
- `/submit` -> `submit.php`
- `/search` -> `search.php`
- `/users/{username}` -> `users.php?username={username}`
- `/rss` -> `rss/index.php`
- `/rss/category/{slug}` -> `rss/category.php?slug={slug}`
- `/rss/user/{username}` -> `rss/user.php?username={username}`
- `/admin` -> `admin/index.php`
- `/admin/{action}` -> `admin/{action}.php`
- `/mod_actions` -> `mod_actions.php`
- `/register` -> `register.php`
- `/login` -> `login.php`
- `/logout` -> `logout.php`

## Account Access

- Public signup can be turned on or off from `/admin`
- When signup is invite-only, `/register` requires a valid invite code
- Users can generate one invite code on their monthly anniversary from their profile page
- Admins can generate invite codes whenever from `/admin`

## Moderation and Abuse Controls

- Banned users (`banned_users`)
- IP bans (`banned_ips`)
- Banned submission domains (`banned_domains`)
- Bot allow/block rules (`bot_rules`)
- Hard word filter (`wordfilter_rules`)
- Suspicious phrase rules (`suspicious_rules`)
- Moderation queue (`moderation_queue`) with `pending/dismissed/acted` states
- Public moderation audit trail (`mod_actions`) with masked IPs

See `MODERATION-TOOLS.md` for the full moderation architecture and admin workflows.

## Search

Access the search page at `/search`. The search supports the following operators:

- **Basic keywords**: Enter words to search titles and descriptions. Multiple keywords are combined with AND logic.
  - Example: `python tutorial` finds posts with both "python" AND "tutorial"

- **-word (exclude)**: Prefix with a hyphen to exclude results containing that word.
  - Example: `javascript -react` finds posts about javascript but excludes those mentioning react

- **user:<username>**: Filter to posts submitted by a specific user.
  - Example: `user:alice` shows only posts submitted by alice

- **cat:<category>**: Filter to a specific category.
  - Example: `cat:technology` shows only posts in the technology category

- **before:<date>**: Filter to submissions before a date (format: YYYY-MM-DD or MM-DD-YYYY).
  - Example: `before:2001-09-11` or `before:09-11-2001` shows posts before that date

You can combine operators:
- Example: `python user:bob cat:technology -react` finds technology posts by bob about python, excluding react

## Security Notes

Current safeguards include:
- CSRF tokens on write actions
- Secure session cookie flags and session ID regeneration on auth
- Password hashing with `password_hash`/`password_verify`
- Policy enforcement checks before write actions

Before production use, still add:
- Login brute-force throttling and lockout strategy
- Auditing/alerting around moderation actions
- Operational backup and restore procedures

## Project Tracking

See `ROADMAP.md` for milestone planning and priority order.
