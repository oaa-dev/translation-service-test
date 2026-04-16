# Translation Management Service

A Laravel 10 API service for managing multi-locale translations across web, mobile, and desktop platforms. Built as a senior-developer coding exercise demonstrating clean architecture, caching strategy, and test coverage.

## Features

- **Authentication** — Laravel Sanctum stateless API tokens
- **Locales** — full CRUD for language configs (`en`, `fr`, `es`, …)
- **Translation Groups** — logical groupings (`auth.login`, `nav.home`) with tag-based platform scoping
- **Translations** — content keyed by `(locale, group, tag)` with eager-loaded relations on list/show endpoints
- **Search & Filter** — translations filterable by `tag`, `key` (partial), `content` (full-text on MySQL), `locale_id`, `translation_group_id`
- **Export** — flat JSON `{ key: content }` map per locale, optimized for frontend consumption (< 500 ms cold, < 100 ms warm)
- **Caching** — version-counter invalidation on both export and list endpoints; works with any cache driver (no Redis required)
- **OpenAPI docs** — Swagger UI at `/api/documentation` (l5-swagger); raw YAML at `/api/v1/docs`

## Architecture

Strict 4-layer stack — controllers delegate, services hold business logic, repositories own queries, models stay thin:

```
HTTP (Controllers/API/V1) → Services (Contracts) → Repositories (BaseRepository) → Eloquent Models
```

- `app/Http/Controllers/API/V1/` — thin controllers, use `ApiResponseTrait`
- `app/Services/` — implement interfaces in `app/Services/Contracts/`, bound in `AppServiceProvider`
- `app/Repositories/` — extend `BaseRepository`, registered as singletons
- `app/Models/` — Eloquent definitions only, no query logic

### Caching Strategy

Two version-counter cache namespaces:

| Namespace | Key | Invalidated by |
|---|---|---|
| Export (per-locale) | `translations_export_version_{code}` | Translation write, group key change |
| List (global) | `translations_list_version` | Translation write, group update/delete |

Increment the version → old cache keys become unreachable and expire naturally. No cache-stampede protection needed; old entries cost nothing.

## Endpoints

All endpoints under `/api/v1/`, auth via `Authorization: Bearer {token}` (Sanctum), rate-limited 60 req/min (export: 30 req/min).

| Method | Path | Notes |
|---|---|---|
| POST | `/auth/login` | Public; returns token |
| POST | `/auth/logout` | Revokes current token |
| `*` | `/locales` | CRUD |
| `*` | `/translation-groups` | CRUD; `?tag=`, `?key=` |
| `*` | `/translations` | CRUD; `?tag=`, `?key=`, `?content=`, `?locale_id=`, `?translation_group_id=`, `?per_page=` |
| GET | `/export/{locale}` | Flat JSON map, no envelope; throttled 30/min |
| GET | `/v1/docs` | Raw OpenAPI YAML |
| GET | `/documentation` | Swagger UI |

CRUD responses use envelope `{ success, message, data, meta }`. Export returns raw flat object for direct frontend consumption.

## Quick Start

### Docker (recommended)

```bash
cp .env.example .env
docker-compose up -d                 # app :8080, phpMyAdmin :8081, MySQL :3306
docker exec translation_app php artisan key:generate
docker exec translation_app php artisan migrate --seed
```

Default seeded user: `admin@example.com` / `password`.

### Without Docker

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve                    # :8000
```

### Seed large dataset (performance testing)

```bash
docker exec translation_app php artisan translations:seed --count=100000 --chunk=1000
```

## Development

```bash
# Lint
docker exec translation_app vendor/bin/pint

# Regenerate OpenAPI spec
docker exec translation_app php artisan l5-swagger:generate

# Dump autoload after adding classes under non-standard paths
docker exec translation_app composer dump-autoload -o
```

## Testing

```bash
# Full suite
docker exec translation_app php artisan test

# Single test
docker exec translation_app vendor/bin/phpunit --filter test_index_filters_by_translation_group_id

# Single file
docker exec translation_app vendor/bin/phpunit tests/Feature/API/V1/TranslationControllerTest.php

# Only unit / feature
docker exec translation_app vendor/bin/phpunit --testsuite Unit
docker exec translation_app vendor/bin/phpunit --testsuite Feature
```

Current suite: **88 tests / 191 assertions**, covering unit tests for enums/repositories/services, feature tests for every endpoint, and performance tests asserting:
- Export cold cache < 500 ms, warm < 100 ms
- Translation search/list < 200 ms on 100 k-row dataset

## Manual smoke test

```bash
TOKEN=$(curl -s -X POST http://localhost:8080/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}' | jq -r '.data.token')

# List with eager-loaded group + locale
curl -s -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/translations | jq '.data[0]'

# Filter by group
curl -s -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8080/api/v1/translations?translation_group_id=1" | jq

# Export (sub-500ms cold, sub-100ms warm)
curl -w "\nTime: %{time_total}s\n" http://localhost:8080/api/v1/export/en
```

## Docker Services

| Service | Port | Purpose |
|---|---|---|
| nginx | 8080 | Web server (proxy to artisan serve) |
| app | 8000 | PHP 8.2, `artisan serve` |
| mysql | 3306 | MySQL 8.0 |
| phpmyadmin | 8081 | DB UI |

## Project Layout

```
app/
├── Console/Commands/          SeedTranslationsCommand (bulk seeder)
├── Enums/                     TagTypeEnum (web|mobile|desktop)
├── Exceptions/                Handler — JSON 401/404/422 responses
├── Http/
│   ├── Controllers/API/V1/    Thin controllers, OpenAPI annotations
│   ├── Requests/              FormRequest validation per action
│   ├── Resources/             API resources, use whenLoaded() for relations
│   └── Traits/                ApiResponseTrait — success/error/paginated envelopes
├── Models/                    Locale, Translation, TranslationGroup, User
├── Repositories/              BaseRepository + one per model
├── Services/                  Business logic + cache invalidation hooks
│   └── Contracts/             Interface bindings (AppServiceProvider)
database/
├── factories/                 Model factories for tests/seeders
├── migrations/                Schema incl. fulltext index on translations.content
└── seeders/                   TranslationSeeder (realistic en/fr/es data)
storage/api-docs/api.yaml      Hand-authored OpenAPI 3.0.3 spec
tests/
├── Unit/                      Enums, repositories, services (mocked)
└── Feature/
    ├── API/V1/                Endpoint-level integration tests
    └── Performance/           Timing assertions on 100k-row dataset
```

## Key Design Decisions

- **Contracts live in `app/Services/Contracts/`** — PSR-4 namespace requires directory parity; do not move files without updating `composer.json` autoload map.
- **Export uses `DB::table()` not Eloquent** — bypasses model hydration for ~3–5× speedup on 100 k-row export. `->pluck('content', 'keys')` returns flat associative array directly.
- **Full-text search on MySQL, LIKE fallback on SQLite** — `TranslationRepository::search` branches on `DB::getDriverName()` so tests run on SQLite without requiring the fulltext index.
- **List cache uses a global version counter** — list responses cross locales/groups/tags, so a single counter is simplest and correct. Per-dimension counters would require per-filter-key lookup.
- **`Cache::increment` on a missing key returns 1** — same as `Cache::get(key, 1)`. All invalidators explicitly `Cache::forever($key, 1)` first so the first real increment actually moves the counter off 1.

## License

MIT.
