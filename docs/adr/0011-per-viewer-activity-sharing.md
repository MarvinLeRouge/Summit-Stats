# 0011 - Per-viewer activity sharing

- Status: Accepted
- Date: 2026-12-15

## Context

Phase 2 adds read-only viewer accounts next to the owner (see [0005](0005-sanctum-single-user-password-auth.md) and [0010](0010-sanctum-spa-session-cookie.md)). The V4 action plan proposed a global `is_public` boolean on activities: a viewer would see every public activity. That makes visibility all-or-nothing across viewers, so an activity meant for one friend is shown to every viewer, including the future public demo account.

## Decision

- `users.role` holds `owner` or `viewer`. The column defaults to `viewer` so a new account is least privileged; the migration marks every account that existed before it as `owner`.
- Sharing is per viewer: an `activity_viewer` pivot (`activity_id`, `user_id`, unique pair, cascade on both deletions). `Activity::visibleTo($user)` returns the user's own activities plus those shared with them, and is the single read filter: `{activity}` route binding (other ids answer 404), activity list, stats query and the stats `activity_id` rule.
- `ActivityPolicy` guards writes: `create` needs the owner role, `update`, `delete` and `share` need the owner role and ownership of the activity. A viewer gets 403 on a write to an activity it can read.
- The owner manages shares with `GET /api/viewers` and `PUT /api/activities/{id}/viewers` (only viewer accounts accepted). Viewer accounts are created and revoked from the command line (`viewer:create`, `viewer:revoke`), with no registration endpoint.

This supersedes the `is_public` flag of the V4 action plan and the "single user" assumption of 0005.

## Consequences

- Each activity is shared with exactly the viewers chosen, and viewers never see each other, nor the share list (returned to the owner only).
- Making an activity visible to every viewer means ticking each one; acceptable for a small group. The public demo account (Phase 2) is one more viewer with its own shares.
- Every new read query on activities must go through `visibleTo`; a raw `Activity::query()` in a controller would bypass sharing rules. The sharing tests cover list, detail, track and stats.
- Deleting a viewer or an activity removes its shares through the foreign keys.
