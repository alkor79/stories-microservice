# Stories Microservice

REST service that stores and serves **stories** (short image/video items attached to an ad). It is called only by the main system's backend, over a private VPN. It is never exposed to end users.

- **Stack:** PHP 8.4, Symfony 7.4, Doctrine ORM (MySQL 8), Redis, Symfony Messenger (RabbitMQ).
- **Port:** nginx listens on `8086`; `docker-compose.yml` publishes it as `8086`.

## Contents

1. [Authentication](#authentication)
2. [Configuration](#configuration)
3. [Running](#running)
4. [Conventions](#conventions)
5. [Data model](#data-model)
6. [Endpoints](#endpoints)
   - [Create](#create) · [Update](#update) · [Management](#management) · [Lists](#lists) · [View and like](#view-and-like)
7. [Queue](#queue)
8. [Error codes](#error-codes)
9. [Redis](#redis)
10. [Tests](#tests)

---

## Authentication

Every request must carry the shared API key:

```
X-Api-Key: <value of API_KEY>
```

A missing or wrong key returns **HTTP 401** `{"code":401,"error":"Unauthorized","data":[]}`. If `API_KEY` is not set on the server, **every** request is refused.

There are no roles. The service trusts the backend: `created_by_admin` (the admin's id) is taken from the request body as given. For that reason the service must only be reachable from the main system, never from a public network.

## Configuration

| Variable | Required | Description |
|---|---|---|
| `APP_ENV` | yes | `prod` in production. Defaults to `dev` in `.env`. |
| `APP_SECRET` | yes | Random secret. Empty in the repository. |
| `API_KEY` | yes | Shared key checked on every request. Use a long random value. |
| `DATABASE_URL` | yes | `mysql://user:pass@host:3306/db?serverVersion=8.0&charset=utf8mb4` |
| `REDIS_DSN` | yes | `redis://[:password@]host[:port][/db]` |
| `MESSENGER_TRANSPORT_DSN` | no | `amqp://user:pass@host:5672/%2f/messages`. Needed only for the queue. |

Real values go in the environment or in git-ignored files (`.env.local`, `.env.dev.local`). Never commit them.

## Running

### Docker

`docker-compose.yml` builds `docker/php/Dockerfile` (PHP 8.4 FPM, nginx and supervisor). Supervisor runs PHP-FPM, nginx and the Messenger consumer (`messenger:consume async`). The container joins the external network `app_shared_network`, which must already exist, and receives `APP_ENV`, `DATABASE_URL`, `REDIS_DSN` and `API_KEY` from the environment:

```bash
API_KEY=change-me REDIS_DSN=redis://redis-nl docker compose up --build
```

The `COPY` lines in the Dockerfile use the paths of the main project (`/project/nl-core/microservices/stories-microservice/…`), so the image builds only from that parent context, not from this repository alone.

### Local development

1. Create `.env.dev.local` (git-ignored) with generated passwords:

   ```dotenv
   MYSQL_PASSWORD=...
   MYSQL_ROOT_PASSWORD=...
   REDIS_PASSWORD=...
   DATABASE_URL=mysql://stories:<MYSQL_PASSWORD>@127.0.0.1:3308/stories?serverVersion=8.0&charset=utf8mb4
   REDIS_DSN=redis://:<REDIS_PASSWORD>@127.0.0.1:6381
   API_KEY=dev-key
   ```

2. Start MySQL (port 3308) and Redis (port 6381), both bound to localhost:

   ```bash
   docker compose -f docker-compose.services.yml --env-file .env.dev.local up -d --wait
   ```

3. Install, migrate, run:

   ```bash
   composer install
   php bin/console doctrine:migrations:migrate
   php -S 127.0.0.1:8086 -t public
   ```

Quick check:

```bash
curl -H "X-Api-Key: dev-key" http://127.0.0.1:8086/update
```

## Conventions

- Methods follow the action: `GET` reads, `POST` creates or runs a command (approve, suspend, reactivate, like, view), `PATCH` changes fields of a story or item, `DELETE` removes an item. Bodies are JSON.
- **Transition:** routes that moved to `PATCH`, `DELETE` or `GET` still accept `POST` for now, and the read routes (`/management/pending`, `/management/active`, `/management/{storyid}/getstory`, `/update/searchitem`) still accept a JSON body. The `POST` variants are deprecated and will be removed once the backend has migrated.
- Read routes take their parameters from the **query string** (`?ip=...`). `DELETE` takes them from the query string or the JSON body, because some proxies drop `DELETE` bodies.
- `ip` is the end user's IPv4 or IPv6 address, not the backend's. Like and view limits and "viewed/liked" flags are per IP.
- **Errors carry a real HTTP status.** The body keeps the internal `code`, and the HTTP status is derived from it (see [Error codes](#error-codes)): `400` malformed JSON, `403` forbidden, `404` not found, `409` conflict, `422` missing or invalid field. Other statuses: `401` (key), `405` (wrong method), `500` (unexpected error).
- Success is `200`, except `POST /create`, which returns `201`. The body `code` is `200` in both cases.
- Dates are ISO 8601 strings in the server timezone (`Europe/Madrid`).

Success:

```json
{ "code": 200, "Message": "Story Created", "data": { "storyID": 12 } }
```

Error (HTTP `409`):

```json
{ "code": 480, "error": "Phone numbers Already Used - 600111222", "data": ["600111222"] }
```

`data` is omitted on success when it is empty.

## Data model

**Story** (`story_stories`): `id`, `ad_id`, `user_id`, `story_name`, `phone`, `mini_image`, `ad_url`, `story_category`, `story_provincia`, `story_city`, `creation_date`, `expiration_date`, `last_change`, `story_status`. A story has phones (`story_phones`), items (`story_items`) and a history (`story_history`).

**Item** (`story_items`): `id`, `item_link`, `item_type`, `item_status`, `item_expire`, `item_code` (unique public code used by `/view` and `/like`), `likes`.

| `story_status` | Meaning |
|---|---|
| 0 | Pending |
| 1 | Approved (active) |
| 2 | Disabled or denied |
| 4 | Deleted (`deletestorybyphones`) |
| 5 | Suspended |

| `item_status` | Meaning |
|---|---|
| 0 | Pending |
| 1 | Active |
| 2 | Denied or disabled |
| 4 | Removed |
| 5 | Suspended |

| `item_type` | Meaning |
|---|---|
| 1 | Image (`jpg`, `png`, `webp`) |
| 2 | Video (`mp4`, `avi`, `webm`) |

Rules:

- An approved item is active for **1 day**. The story's `expiration_date` follows its newest active item.
- A story can have at most **10 active items**.
- An expired item can be reactivated for **2 days** after it expired.
- Every change writes a `story_history` row (`ip`, `admin_id`, state before and after).

---

## Endpoints

Routes are grouped by area. Write bodies are JSON. `POST` in parentheses is the deprecated transition method (see [Conventions](#conventions)).

| Method | Route | Purpose |
|---|---|---|
| POST | `/create` | Create a story (`201`) |
| PATCH (POST) | `/update/changedetails` | Change name or image, by `ad_id` |
| PATCH (POST) | `/update/{storyid}/details` | Change name or image, by story id |
| PATCH (POST) | `/update/{adid}/changelocation` | Change province, city or category |
| POST | `/update/{storyid}/additems` | Add items |
| GET | `/update/{userid}/getphones` | Phones used by a user |
| GET | `/update/{userid}/getstories` | Stories of a user |
| GET | `/update/searchitem` | Find an item by link |
| PATCH (POST) | `/update/replaceitem` | Replace an item's link |
| DELETE (POST) | `/update/{storyid}/delete/{itemid}` | Remove an item |
| POST | `/update/deletestorybyphones` | Delete a story whose phones moved to another ad |
| POST | `/update/suspend` | Suspend a story |
| POST | `/update/reactivate` | Reactivate a suspended story |
| POST | `/update/{storyid}/reactivate/{itemid}` | Reactivate an expired item |
| GET (POST) | `/management/pending` | Stories with pending items |
| GET (POST) | `/management/active` | Active stories, with filters |
| GET (POST) | `/management/{storyid}/getstory` | One story |
| POST | `/management/{storyid}/approve` | Approve or deny items |
| POST | `/management/{storyid}/disable` | Disable a story |
| GET | `/citylist/{city}/{cat}/{ip}` | Active stories of a city |
| GET | `/provincelist/{province}/{cat}/{ip}` | Active stories of a province |
| POST | `/view` | Mark an item as viewed |
| POST | `/like` | Like or unlike an item |
| GET | `/update`, `/management/` | Short route hints |

### Create

#### `POST /create`

Creates a story for an ad. The story is **pending** unless at least one item has `item_status` 1, in which case it is approved immediately and added to the Redis lists.

| Field | Required | Description |
|---|---|---|
| `ad_id` | yes | Integer |
| `user_id` | yes | Integer |
| `story_name` | yes | |
| `ad_url` | yes | Link to the ad |
| `mini_image` | yes | Cover image |
| `story_provincia` | yes | Province code |
| `story_category` | yes | Category code |
| `ip` | yes | |
| `phones` | yes | Array of phone numbers. None may belong to another story. |
| `story_city` | no | |
| `created_by_admin` | no | Admin id, stored in the history |
| `items` | no | `[{ "item_link", "item_type": 1\|2, "item_status": 0\|1 }]` |

Returns HTTP `201` with `data`: `storyID`, `processed_at`, `storydata` (the story, only when auto-approved; otherwise `[]`).

Errors: 451, 452, 453, 454, 456, 461, 468, 476, 477, 478, 480, 481.

### Update

Ownership is decided by the caller: send `user_id` (the story owner) for user actions, or `created_by_admin` for admin actions.

#### `PATCH /update/changedetails`

Changes an **active** story found by `ad_id` and `user_id`.

Body: `ad_id`, `user_id`, `ip`, `created_by_admin`, and `story_name` and/or `mini_image`. Errors: 451, 452, 460 (no active story for that `ad_id`), 450 (nothing changed).

#### `PATCH /update/{storyid}/details`

Same change, found by story id. Body: `story_name`, `mini_image`, `ip`, `created_by_admin`. Errors: 451, 460, 450.

#### `PATCH /update/{adid}/changelocation`

Moves a story between province, city or category lists. The ad is read from `ad_id` in the body; the `{adid}` path segment is not used.

Body: `ad_id`, `ip`, and `user_id` (not needed when `created_by_admin` is sent). Optional: `categoria`, `provincia`, `city`; a field that is not sent keeps its current value. Send `"city": ""` to clear the city. The story leaves its old province and city lists and enters the new ones. Errors: 451, 484, 460, 450.

#### `POST /update/{storyid}/additems`

Adds items. Body: `ip`, `created_by_admin`, `items` (`item_link`, `item_type` 1 or 2, `item_status` 0 or 1, same as create).

Returns `data`: `active_items`, `pending_items`, `added`. Errors: 451 (no body), 486 (no `items`), 460 (story not found), 464 (badly formatted item), 465 (story was rejected), 466 (more than 10 active items).

#### `GET /update/{userid}/getphones`

Phones of a user. `data`: list of `phone_number`, `story`, `story_status`, `expiration_date`.

#### `GET /update/{userid}/getstories`

Stories of a user with their pending and active items. The response is a **plain JSON array**, not wrapped in `code`/`data`. Each item also has `time_left` and `reactivable` (1 when it can be reactivated).

#### `GET /update/searchitem`

Finds an item by link. The link goes in the query string: `GET /update/searchitem?item_link=…`. A JSON body `{ "item_link": "…" }` is still accepted during the transition.

Returns `data`: `item_id`, `item_status`, `item_expire`, `item_code`, `story_id`, `story_status`, `user_id`. Error: 470 (no link sent, or item not found).

#### `PATCH /update/replaceitem`

Replaces an item's link. Body: `old_link`, `new_link`, `ip`, `created_by_admin`. Returns the same `data` as `searchitem`. Error: 470. The Redis lists are refreshed when the item is active.

#### `DELETE /update/{storyid}/delete/{itemid}`

Removes an item (`item_status` 4). Send `ip`, `created_by_admin`, and `user_id` for non-admin calls, in the query string (`?ip=…&created_by_admin=…`) or in a JSON body. Errors: 470 (item not found), 460 (the item does not belong to that story), 483 (story belongs to another user).

#### `POST /update/deletestorybyphones`

When the given `phones` are used by a **different** ad's story, the story of `ad_id` is deleted (status 4) and its items disabled. Body: `ad_id`, `phones`, `ip`, `created_by_admin`. Returns "There are no Changes Required" when no other story uses the phones.

#### `POST /update/suspend` and `POST /update/reactivate`

Suspend an active story (items become status 5) or reactivate a suspended one.

Body: `ad_id`, `ip`, and `user_id` (not needed when `created_by_admin` is sent). Errors: 451, 484, 460 (no matching story), 485 (wrong current status).

#### `POST /update/{storyid}/reactivate/{itemid}`

Reactivates an expired item for another day and resets its likes. Body: `ip`, `created_by_admin`, `user_id` for non-admin calls.

Returns `data`: `time_left`, `item_expire`, `item_id`. Errors: 470 (item not found, not active or outside the 2-day window), 460 (the item does not belong to that story), 479 (10 active items), 483.

### Management

Admin screens. Every call needs `ip` (error 468) and `created_by_admin` (error 475).

The three read routes are `GET` with the parameters in the query string, for example `GET /management/pending?ip=1.2.3.4&created_by_admin=7`. A JSON body with `POST` is still accepted during the transition.

#### `GET /management/pending`

Parameters: `ip`, `created_by_admin`. `data`: stories that have pending items, each listing only its pending items.

#### `GET /management/active`

Parameters: `ip`, `created_by_admin`, and optional filters `city`, `provincia`, `user_id`, `ad_id`, `expiration_min`, `expiration_max`. `data`: the matching stories with their items.

`expiration_min` and `expiration_max` are dates (for example `2025-05-30T09:25:37+00:00`) and filter on the **item** expiry. Without them, stories with an active, not yet expired item are returned. An invalid date returns 451.

#### `GET /management/{storyid}/getstory`

Parameters: `ip`, `created_by_admin`. Errors: 468, 459 (invalid id), 475, 460 (story not found).

#### `POST /management/{storyid}/approve`

Body: `ip`, `created_by_admin`, `items: [{ "item_id", "item_status" }]` where `item_status` 1 approves and 2 denies. The story becomes approved when at least one item is approved. Errors: 451, 460, 467, 468.

#### `POST /management/{storyid}/disable`

Body: `ip`, `created_by_admin`. Sets the story and **all** its items to disabled, whatever their state, and removes the story from the Redis lists.

### Lists

Lists are served **from Redis only**; nothing is rebuilt from the database. A story appears after it is approved.

#### `GET /citylist/{city}/{cat}/{ip}` and `GET /provincelist/{province}/{cat}/{ip}`

| Parameter | Description |
|---|---|
| `city` / `province` | City name or province code. For provinces, `0` means all of Spain. |
| `cat` | Category code. `0` means all. |
| `ip` | The end user's IP, used for the `viewed` and `liked` flags. Invalid IPs return 463. |

`data` is a list of stories, unseen ones first, then by most recent change:

| Field | Description |
|---|---|
| `story_name` | First 19 characters |
| `mini_image`, `ad_id`, `ad_url` | |
| `ago` | Text such as `5 minutes ago` |
| `viewed` | `yes` when this IP has seen all items |
| `item_count` | Number of items |
| `items` | `item_link`, `item_code`, `item_type`, `viewed`, `liked`, `likes` |

Error 471 when the list is empty. Expired items and stories are removed from Redis as they are found.

### View and like

#### `POST /view`

Body: `code` (item code), `ip`. Records a view and remembers it for the IP until the item expires. Returns `data`: `itemid`, `code`. Errors: 451 (no body), 470 (`code` missing or item not found), 468 (`ip` missing).

#### `POST /like`

Body: `code`, `ip`. Likes the item, or removes the like when this IP already liked it. Returns `data`: `itemId`, `storyId`, `action` (`add` or `remove`). Errors: 470, 463.

---

## Queue

The only message the service accepts is the change of a media link. It arrives **asynchronously** through RabbitMQ and nothing else is consumed, dispatched or exposed over HTTP.

The consumer (`messenger:consume async`, run by supervisor) reads the queue `stories_path_change` (exchange `stories_path_change`, type `direct`) of `MESSENGER_TRANSPORT_DSN`. The main system publishes a JSON message:

```json
{ "oldpath": "/media/old.mp4", "newpath": "/media/new.mp4" }
```

For every item whose `item_link` equals `oldpath`, the consumer sets `newpath`, records a history row and refreshes the Redis lists if the item is active. A message without both fields is rejected.

## Error codes

The body `code` is the internal code below. The HTTP status is derived from it; a code that is not listed answers `400`.

| Code | HTTP | Meaning |
|---|---|---|
| 450 | 422 | Nothing changed |
| 451 | 400 | JSON empty or badly formatted |
| 452 | 422 | `ad_id` empty or not an integer |
| 453 | 422 | `user_id` empty or not an integer |
| 454 | 422 | `story_name` empty |
| 456 | 422 | `mini_image` empty |
| 459 | 422 | `storyid` empty or not an integer |
| 460 | 404 | Story not found (the message names the id) |
| 461 | 422 | Province missing |
| 463 | 422 | Bad or missing IP |
| 464 | 422 | Badly formatted item (missing key or bad `item_type`) |
| 465 | 409 | Story was rejected, create a new one |
| 466 | 409 | More than 10 active items |
| 467 | 403 | Only admins can change item status |
| 468 | 422 | IP is mandatory |
| 470 | 404 | Item not found or expired |
| 471 | 404 | No story in this province or city |
| 472 | 409 | Story cannot be reactivated in its current status |
| 473 | 409 | Story expiration outside the allowed interval |
| 474 | 409 | Not enough active items to reactivate |
| 475 | 403 | Only admins can access management |
| 476 | 422 | `ad_url` missing |
| 477 | 422 | `story_category` missing |
| 478 | 422 | `phones` missing or empty |
| 479 | 409 | Too many active items in the story |
| 480 | 409 | Phone numbers already used by another story |
| 481 | 422 | Item link does not match its `item_type` |
| 482 | 422 | New item link missing |
| 483 | 403 | Story does not belong to this user |
| 484 | 422 | `user_id` and `ad_id` are mandatory |
| 485 | 409 | Story cannot be suspended or reactivated |
| 486 | 422 | No items sent |

## Redis

| Key | Content | TTL |
|---|---|---|
| `provinceHash:{province}` and `provinceHash:all` | JSON of the active stories of a province | 24 h, refreshed on write |
| `cityHash:{city}` | JSON of the active stories of a city | 24 h, refreshed on write |
| `views:{ip}` | Items viewed by an IP | Until the item expires |
| `likes:{ip}` | Items liked by an IP | No TTL. Expired entries are removed when the IP's likes are read. |
| `storyLikes:{storyId}` | Like counters per item | Until the story's items expire |

Redis is also the Symfony cache (`REDIS_DSN`).

## Tests

```bash
vendor/bin/phpunit
```

The tests need MySQL and Redis, and the PHP extensions `pdo_mysql` and `redis`.

- Database: the test environment appends `_test`, so the database is `<name>_test` (for example `stories_test`). Create it with a MySQL account that may create databases, grant the application user access to it, then run `php bin/console doctrine:schema:create --env=test`.
- Redis: `.env.test` uses database `15` of `redis-nl`. **The tests run `FLUSHDB`**, so never point `REDIS_DSN` at a Redis with data you need. Override it in `.env.test.local`.
- The database is not rolled back between runs, so tests create unique data.
