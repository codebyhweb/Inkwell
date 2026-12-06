# Inkwell

> Read, write, publish and monetize stories — mobile-first.

`React Native (Expo)` · `TypeScript` · `PHP 8.3` · `SQLite / MySQL`

---

## Overview

Inkwell is a publishing platform for novels, short stories, poems and serialised fiction. Writers publish
chapter by chapter, readers follow works and get reading lists, and the backend handles payouts.
The backend is a dependency-free PHP application; the client is a React Native app.

## Features

- Chapter-based publishing with drafts and scheduling
- Reading progress, library and personalised feed
- Payout / monetisation ledger
- Moderation and reporting, plus a docs set for the platform rules

## Tech Stack

- React Native (Expo)
- TypeScript
- PHP 8.3
- SQLite / MySQL

## Project Structure

```
inkwell/
├── `frontend/` — Expo React Native client
├── `backend/` — PHP API, migrations and seeders
├── `docs/` — product and moderation rules
```

## Getting Started

```bash
git clone https://github.com/codebyhweb/inkwell
```

```
cd backend && cp .env.example .env && php migrations.php
```

```
cd frontend && npm install && npx expo start
```

## Configuration

Secrets are never committed. Copy `.env.example` to `.env` and supply your own values.



## License

MIT — see [LICENSE](LICENSE).

---

Built by [CodeByHWeb](https://github.com/codebyhweb).
