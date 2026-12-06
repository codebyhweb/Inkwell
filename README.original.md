# Readora

> A platform where people **discover, read, write, publish, and monetize** novels, short stories, poems, comics, and serialized content.
>
> Inspired by Wattpad · Royal Road · WebNovel · Medium · Kindle Vella.

## Stack

| Layer | Tech | Location |
| --- | --- | --- |
| Mobile app | React Native (**Expo SDK 54**, TypeScript) | `frontend/` |
| Backend | **NexaPHP** (PHP 8.3) + SQLite/MySQL | `backend/` |

---

## Backend — NexaPHP

### Run

```bash
cd backend
composer install          # first time only
php nexa serve 7272       # dev server — binds 0.0.0.0, reachable on LAN for devices
```

### Migrations

```bash
cd backend
php nexa migrate          # apply pending migrations
```

### JSON API

All endpoints return the envelope `{ "success": bool, "message": string, "data": ... }`
and are CORS-enabled for the Expo app. Auth is **token-based**: send
`Authorization: Bearer <token>` for protected routes.

| Method | Path | Description | Auth |
| --- | --- | --- | --- |
| `GET` | `/api` | API information + endpoint list | — |
| `GET` | `/api/health` | Service health check | — |
| `POST` | `/api/register` | Create reader/writer (`type`, `username`/`pen_name`, `email`, `password`) → token | — |
| `POST` | `/api/login` | Login (`type`, `email`, `password`) → token | — |
| `POST` | `/api/logout` | Revoke current token | ✔ |
| `GET` | `/api/me` | Current account profile | ✔ |
| `GET` | `/api/home` | Home feed: `trending`, `picks`, `genres`, `continue_reading` (if reader token) | optional |
| `GET` | `/api/stories` | List/search: `q`, `category`, `tag`, `premium`, `completed`, `sort` (trending/latest/rating), `page`, `limit` | — |
| `GET` | `/api/stories/{uuid}` | Story detail + chapter list | — |
| `GET` | `/api/categories` | Genres with story counts | — |
| `GET` | `/api/tags` | Tag list | — |

**Demo accounts** (seeded; password `password123`): reader `amara@readora.test`,
writers `R. Castellan` → `rcastellan@readora.test` etc., admin `admin@readora.test`.

```
api/
  AuthController     register, login, logout, me
  HomeController     /home feed
  StoryController    list + detail
  DiscoverController categories + tags
services/
  AuthService        token issue / verify / current actor
  StoryService       feed + search queries
models/              Reader, Writer, Admin, Story, Chapter, Category, Tag, Language
```

### Database design (important)

- **No `users` table and no `roles` column.** Accounts are split into three
  separate tables: `admins`, `writers`, `readers`.
- **Every table has an auto-increment `id` and a unique `uuid`.**
- Interaction tables reference any account type polymorphically via
  `*_reader_id` / `*_writer_id` / `*_admin_id` (exactly one is set).
- Migrations are built with `app/database/Schema.php` (portable DDL helper):

  ```
  migrations/
    m0001_initial.php      identity: admins, writers, readers, languages
    m0002_content.php      categories, tags, stories, chapters, chapter_views
    m0003_engagement.php   bookmarks, favorites, ratings, reviews, comments, reactions, follows, reading_history, collections
    m0004_monetization.php plans, subscriptions, wallets, transactions, withdrawals, advertisements
    m0005_gamification.php achievements, badges, user_badges, reading_streaks, notifications
    m0006_system.php       reports, settings, audit_logs
  ```

---

## Frontend — Expo (React Native)

### Run

```bash
cd frontend
npm install               # first time only
npx expo start            # QR code → Expo Go on device, or press a / i / w
```

The app resolves the backend automatically in development:
- **Physical device** → uses your dev machine's LAN IP (from the Expo dev server).
- **Android emulator** → `10.0.2.2:7272`
- **iOS simulator / web** → `localhost:7272`

Keep the backend running (`php nexa serve 7272`) and the home screen will show
a live "Connected" status from `GET /api/health`.

### Structure

```
frontend/
  App.tsx                 # Readora home screen (backend connection check)
  src/
    config/api.ts         # API base URL resolution
    services/api.ts       # typed API client (apiGet / fetchHealth)
```

---

## Roadmap (from product spec)

Readers · Writers · Admins · Search · Reading experience · Bookmarks · Comments ·
Reactions · Ratings · Notifications · Writer dashboard · Analytics · Gamification ·
AI features · Monetization (Paystack / Flutterwave / Monnify / Stripe / PayPal).
