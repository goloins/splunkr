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
- [ ] Fix remaining homepage TODO markers and visual parity details

### M1 - core product loop
- [ ] Submit link page (`submit.php`) + validation
- [ ] Item details page (`item.php`) with full comments list
- [ ] Vote endpoint (`vote.php`) with one-vote-per-user enforcement
- [ ] Increment/decrement vote counters safely
- [ ] Sort modes (`top`, `new`, `upcoming`)

### M2 - anti-abuse + trust
- [ ] CSRF tokens for all write actions
- [ ] Basic spam heuristics + URL/domain cooldowns
- [ ] Login attempt throttling
- [ ] Optional email verification

### M3 - 2006 social news experience pass
- [ ] Classic layout polish in `css/`
- [ ] Old-school interaction scripts in `js/`
- [ ] Category side rail and date/range filters
- [ ] RSS feed pages in `rss/`

### M4 - social/community depth
- [ ] User profile pages (`/users/{username}`)
- [ ] Saved stories / history
- [ ] Admin/mod queue for flagged content

## Open Questions

- Should voting be score-only, or score + bury/downvote?
- Should homepage be strictly 24h (`fetch_items`) or configurable by category?
- How strict should duplicate URL detection be?

## Suggested Next Build Order

1. Build submit + item + vote endpoints as one coherent vertical slice.
2. Add CSRF + login throttling before exposing write actions publicly.
3. Backfill styles and era-appropriate UI once the data loop is stable.
