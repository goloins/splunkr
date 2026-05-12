# splunkr roadmap

## Vision

Build a close clone of old Digg (circa 2006), but lightweight enough to deploy on simple LAMP hosting.

## Milestones

### M0 - baseline wiring (done/in progress)
- [x] Homepage feed shell
- [x] Category feed page
- [x] Registration/login/logout scaffolding
- [x] SQL baseline schema
- [x] `.htaccess` route mapping
- [x] Fix remaining homepage TODO markers and visual parity details

### M1 - core product loop
- [x] Submit link page (`submit.php`) + validation
- [x] Item details page (`item.php`) with full comments list
- [x] Vote endpoint (`vote.php`) with one-vote-per-user enforcement
- [x] Increment/decrement vote counters safely
- [x] Sort modes (`top`, `new`, `upcoming`)

### M2 - anti-abuse + trust
- [x] CSRF tokens for all write actions
- [x] Basic spam heuristics: per-user rate limit, domain cooldown, word filter (`wordfilter.txt`)
- [ ] Login attempt throttling
- [ ] Optional email verification

### M3 - 2006 social news experience pass
- [x] Classic layout polish in `css/`
- [x] Old-school interaction scripts in `js/`
- [x] Markdown rendering in comments (`render_comment()` — bold, italic, code, links, blockquotes, lists)
- [ ] Category side rail and date/range filters
- [x] RSS feed pages in `rss/` (site feed, per-category, per-user)

### M4 - social/community depth
- [x] User profile pages (`/users/{username}`) — submissions list, stats, member-since, per-user RSS link
- [x] Saved stories / history
- [x] Admin panel foundation (`/admin` + `/admin/<action>`) with database-backed wordfilter management
- [x] Admin moderation foundation (banned domains, banned users, IP bans, bot rules)
- [x] Admin/mod queue for flagged content (pending/dismissed/acted workflow)
- [x] Suspicious queue + admin-configurable suspicious phrase rules

## Open Questions

- Should voting be score-only, or score + bury/downvote?
- Should homepage be strictly 24h (`fetch_items`) or configurable by category?
- How strict should duplicate URL detection be?

## Suggested Next Build Order

1. Build submit + item + vote endpoints as one coherent vertical slice.
2. Add CSRF + login throttling before exposing write actions publicly.
3. Backfill styles and era-appropriate UI once the data loop is stable.
