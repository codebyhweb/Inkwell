# Unified reader/writer accounts — migration plan

Goal (spec §5.1): *"A single account may function as both a reader and a writer. Users
should not need separate accounts to access the writing features."*

## Why this is big

Today the platform has **three separate account tables** (`readers`, `writers`, `admins`)
and the split is assumed almost everywhere:

| Area | Current assumption |
|---|---|
| `AuthService::ACTOR_MODELS` | reader / writer / admin are distinct models |
| `POST /api/login` | client passes `type` to pick the table |
| Every engagement table | polymorphic actor columns (`owner_reader_id`, `owner_writer_id`, …) |
| `follows` | `follower_reader_id` / `following_writer_id` pairs |
| Mobile app | register screen is reader-only; no writer role in `AuthContext` |
| Writer Studio | separate session login (`WriterSession`) |
| Admin Portal | separate session login (`AdminSession`) |

Changing the model means touching the schema, auth, ~15 models, all services, both web
portals, and the mobile app. **It is not a single migration.**

## Recommended approach: keep the tables, add a link

Rather than a risky destructive merge, model the relationship explicitly:

1. New nullable `writers.reader_id` (FK → `readers.id`, unique).
2. A reader "becomes a writer" by creating a writer profile row linked to their reader id.
3. Login stays reader-based; `/api/me` returns an optional `writer` block when linked.
4. Writer Studio authorises by `readers.id` → looks up `writers.reader_id`.

This keeps all existing polymorphic actor columns valid (owner_reader_id for reading
actions, owner_writer_id for publishing actions) and is fully backwards compatible.

### Why not merge into one `users` table

- Every one of the ~20 FKs (`owner_reader_id`, `owner_writer_id`, `following_writer_id`, …)
  points at `readers(id)` or `writers(id)`. A merge means rewriting all of them.
- Existing seeded data, the mobile app, and both portals depend on current ids.
- High risk of orphaned rows with no upside for the spec requirement.

## Phased plan

### Phase 1 — Schema (additive, low risk)
- `m0023_writer_profiles.php`: add `writers.reader_id BIGINT UNSIGNED NULL` + unique index + FK.
- Backfill: for seed data, create/attach reader rows for existing writers (optional; can
  be skipped — existing writers keep working independently).
- No column drops. Rollback = drop the column/index.

### Phase 2 — Auth (medium risk)
- `WriterSession` gains `loginAsReader()`; `/studio` accepts a reader session that owns a
  writer profile.
- `AuthService::actorFromRequest()` unchanged.
- `GET /api/me` adds `writer` (uuid, pen_name, verified) when linked.
- `POST /api/writer/enable` creates a writer profile for the signed-in reader
  (pen name + bio), returns the new writer payload.

### Phase 3 — Writer features in the app (medium)
- Reader-facing "Become a writer" entry → creates profile.
- Optional in-app "My stories" screen reusing the existing studio endpoints via API.
- Keep the web Writer Studio working unchanged (it can also accept a reader session).

### Phase 4 — Cleanup (optional)
- Deprecate the `type` parameter on login (default to reader), keep it accepted for
  backwards-compatibility until the app ships without it.

## Risks

| Risk | Mitigation |
|---|---|
| Duplicate emails across readers/writers tables | Phase 2 uniqueness check: a linked writer keeps its own email but must match the reader's, or is migrated |
| Existing writers with no reader row | Backfill or leave unlinked; they keep their current login path |
| Two-portal session confusion (reader + writer in one browser) | Sessions are separate keys (`reader_id` vs `writer_id`); Phase 2 adds an explicit "acting as" resolution |
| Data loss | Purely additive migration; no `DROP` in phase 1 |
| Breaking the mobile app | `/api/me` change is additive (new optional key) |

## Open questions for the product owner

1. When a reader becomes a writer, should the pen name be separate from the username?
   (Recommended: yes — readers keep a handle, writers get a public pen name.)
2. Should an existing writer account be able to *also* read (i.e. gain a reader profile)?
   If yes, phase 1 needs the reverse backfill as well.
3. Do writer earnings/payouts attach to the reader or the writer profile?
   (Recommended: writer profile — payouts stay stable if a pen name changes.)

## Effort estimate

- Phase 1: small (one migration + rollback).
- Phase 2: medium (auth plumbing + 2 endpoints + writer studio session change).
- Phase 3: medium/large (new screens).
- Phase 4: small.

Recommend shipping phases 1–2, then deciding on phase 3 based on product priorities.
