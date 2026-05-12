# MODERATION TOOLS

This document describes the moderation and anti-abuse infrastructure in splunkr.

## Overview

splunkr moderation has two queue types:

- `mod`: hard policy events (blocked write attempts, abuse actions)
- `suspicious`: soft heuristics (content matched suspicious phrases but was still accepted)

Admins review queue items and move them through:

- `pending`
- `dismissed`
- `acted`

Public moderation transparency is exposed at `/mod_actions`, which shows the moderation audit trail with sensitive IP data masked.

Account access is also settings-driven: admins can toggle public signup from `/admin`, and invite codes are required whenever signup is closed.

## Admin Routes

- `/admin` dashboard
- `/admin/modqueue` review hard-policy queue
- `/admin/suspicious` manage suspicious phrases + review suspicious queue
- `/admin/wordfilter` manage hard blocklist words/phrases
- `/admin/domains` manage banned submission domains
- `/admin/users` manage banned users
- `/admin/ips` manage IP bans
- `/admin/bots` manage bot allow/block rules
- `/mod_actions` public moderation audit trail and transparency page

The admin dashboard also includes a public signup toggle and an invite-code generator for administrators.

Routing is handled by `.htaccess` with:

- `/admin` -> `admin/index.php`
- `/admin/{action}` -> `admin/{action}.php`

## Database Tables

- `wordfilter_rules`: hard blocking phrases
- `suspicious_rules`: soft suspicious phrases
- `moderation_queue`: moderation records (`mod`/`suspicious`)
- `banned_users`: user account bans
- `banned_ips`: IP bans
- `banned_domains`: submission domain bans
- `bot_rules`: user-agent pattern allow/block rules
- `mod_actions`: moderation audit trail for bans, unbans, and queue quick actions
- `site_settings`: global toggles such as public signup on/off
- `invite_codes`: invite issuance and redemption records

`moderation_queue` includes:

- queue metadata (`queue_type`, `status`, timestamps)
- event shape (`item_type`, `item_id`)
- actor context (`user_id`, `username`, `ip_address`, `user_agent`)
- reason fields (`reason_code`, `reason_text`)
- optional detail (`content_excerpt`, `meta_json`)

## Queue Producers

### Hard-policy queue (`mod`)

When write actions are blocked by policy checks (`get_action_block_reason`), entries are written to `moderation_queue` as `queue_type='mod'`:

- blocked submit attempts
- blocked comment attempts
- blocked vote attempts
- blocked save attempts

### Suspicious queue (`suspicious`)

When content passes validation but matches enabled `suspicious_rules`, entries are written as `queue_type='suspicious'`:

- accepted submission matches
- accepted comment matches

The queue record stores matched phrases in `meta_json.hits`.

## Queue Noise Control

`enqueue_moderation_item()` applies two controls:

- dedupe window (`MODQUEUE_DEDUPE_WINDOW_MINUTES`): suppresses near-identical pending events
- per-IP + reason rate cap (`MODQUEUE_RATE_LIMIT_PER_HOUR`): suppresses flood bursts

These controls reduce moderator spam while preserving meaningful events.

## Review and Actions

From queue UIs, admins can:

- dismiss item
- mark acted
- quick action: ban user
- quick action: ban IP
- quick action: ban domain

Quick actions route through `apply_moderation_quick_action()` and then mark the queue item as `acted`.

All ban and unban operations are also recorded in `mod_actions` so the public page can reflect a readable history of moderator activity.

## Bot Detection Model

Bot classification combines:

- explicit admin rules (`bot_rules` allow/block patterns)
- built-in known-good bot list (`googlebot`, `archivebot`)
- fallback heuristic on user-agent for bot-like keywords

Blocked bot write attempts are sent to the `mod` queue.

## Operational Notes

1. Existing installations must run schema migration SQL for new moderation tables.
2. Queue entries may contain user-submitted text excerpts; treat exports/logs accordingly.
3. Queue status changes are moderator-facing workflow controls and should be considered operational records.
4. Public audit entries on `/mod_actions` intentionally mask IP addresses while preserving the action, reason, moderator, and target user/domain where applicable.
5. Invite code generation is restricted to monthly anniversaries for regular users; admins can generate codes at any time.

## Known Gaps

- Login attempt throttling is not yet implemented.
- Automated escalation rules (for repeated suspicious hits) are not yet implemented.