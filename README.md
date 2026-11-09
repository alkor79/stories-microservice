# Stories Microservice

REST service that stores and serves **stories** (short image/video items attached to an ad). It is called only by the main system's backend, over a private VPN. It is never exposed to end users.

- **Stack:** PHP 8.4, Symfony 7.4, Doctrine ORM (MySQL 8), Redis, Symfony Messenger (RabbitMQ).
- **Port:** nginx listens on `8086` inside the container.

## Contents

1. [Authentication](#authentication)
2. [Configuration](#configuration)
3. [Running](#running)
4. [Conventions](#conventions)
5. [Data model](#data-model)
6. [Endpoints](#endpoints)
   - [Create](#create) · [Update](#update) · [Management](#management) · [Lists](#lists) · [View and like](#view-and-like) · [Queue](#queue)
7. [Error codes](#error-codes)
8. [Redis](#redis)
9. [Tests](#tests)
10. [Known issues](#known-issues)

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

- Requests with a body are `POST` with a JSON body. Lists are `GET` with parameters in the path.
- `ip` is the end user's IPv4 or IPv6 address, not the backend's. Like and view limits and "viewed/liked" flags are per IP.
- **Application errors return HTTP 200** with a non-200 `code` in the body. Always check `code`, not only the HTTP status. HTTP errors are `401` (key), `404` (unknown route), `405` (wrong method) and `500`.
- Dates are ISO 8601 strings in the server timezone (`Europe/Madrid`).

Success:

```json
{ "code": 200, "Message": "Story Created", "data": { "storyID": 12 } }
```

Error:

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

Routes are grouped by area. All `POST` bodies are JSON.

| Method | Route | Purpose |
|---|---|---|
| POST | `/create` | Create a story |
| POST | `/update/changedetails` | Change name or image, by `ad_id` |
| POST | `/update/{storyid}/details` | Change name or image, by story id |
| POST | `/update/{adid}/changelocation` | Change province, city or category |
| POST | `/update/{storyid}/additems` | Add items |
| GET | `/update/{userid}/getphones` | Phones used by a user |
| GET | `/update/{userid}/getstories` | Stories of a user |
| GET | `/update/searchitem` | Find an item by link |
| POST | `/update/replaceitem` | Replace an item's link |
| POST | `/update/{storyid}/delete/{itemid}` | Remove an item |
| POST | `/update/deletestorybyphones` | Delete a story whose phones moved to another ad |
| POST | `/update/suspend` | Suspend a story |
| POST | `/update/reactivate` | Reactivate a suspended story |
| POST | `/update/{storyid}/reactivate/{itemid}` | Reactivate an expired item |
| POST | `/management/pending` | Stories with pending items |
| POST | `/management/active` | Active stories, with filters |
| POST | `/management/{storyid}/getstory` | One story |
| POST | `/management/{storyid}/approve` | Approve or deny items |
| POST | `/management/{storyid}/disable` | Disable a story |
| GET | `/citylist/{city}/{cat}/{ip}` | Active stories of a city |
| GET | `/provincelist/{province}/{cat}/{ip}` | Active stories of a province |
| POST | `/view` | Mark an item as viewed |
| POST | `/like` | Like or unlike an item |
| POST | `/api/send-async` | Dispatch a test message to the queue |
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

Returns `data`: `storyID`, `processed_at`, `storydata` (the story, only when auto-approved; otherwise `[]`).

Errors: 451, 452, 453, 454, 456, 461, 468, 476, 477, 478, 480, 481.

### Update

Ownership is decided by the caller: send `user_id` (the story owner) for user actions, or `created_by_admin` for admin actions.

#### `POST /update/changedetails`

Changes an **active** story found by `ad_id` and `user_id`.

Body: `ad_id`, `user_id`, `ip`, `created_by_admin`, and `story_name` and/or `mini_image`. Errors: 451, 452, 450 (nothing changed).

#### `POST /update/{storyid}/details`

Same change, found by story id. Body: `story_name`, `mini_image`, `ip`, `created_by_admin`. Errors: 451, 459, 450.

#### `POST /update/{adid}/changelocation`

Moves a story between province, city or category lists. The ad is read from `ad_id` in the body; the `{adid}` path segment is not used.

Body: `ad_id`, `user_id`, `ip`, `created_by_admin`, `categoria`, `provincia`, `city`. Errors: 451, 484, 459, 450.

#### `POST /update/{storyid}/additems`

Adds items. Body: `ip`, `created_by_admin`, `items` (`item_link`, `item_type` 1 or 2, `item_status` 0 or 1, same as create).

Returns `data`: `active_items`, `pending_items`, `added`. Errors: 459, 464, 465 (story was rejected), 466 (more than 10 active items).

#### `GET /update/{userid}/getphones`

Phones of a user. `data`: list of `phone_number`, `story`, `story_status`, `expiration_date`.

#### `GET /update/{userid}/getstories`

Stories of a user with their pending and active items. The response is a **plain JSON array**, not wrapped in `code`/`data`. Each item also has `time_left` and `reactivable` (1 when it can be reactivated).

#### `GET /update/searchitem`

Finds an item by link. The link goes in a JSON **body**: `{ "item_link": "…" }`.

Returns `data`: `item_id`, `item_status`, `item_expire`, `item_code`, `story_id`, `story_status`, `user_id`. Error: 470.

#### `POST /update/replaceitem`

Replaces an item's link. Body: `old_link`, `new_link`, `ip`, `created_by_admin`. Returns the same `data` as `searchitem`. Error: 470. The Redis lists are refreshed when the item is active.

#### `POST /update/{storyid}/delete/{itemid}`

Removes an item (`item_status` 4). Body: `ip`, `created_by_admin`, and `user_id` for non-admin calls. Errors: 459, 470, 483 (story belongs to another user).

#### `POST /update/deletestorybyphones`

When the given `phones` are used by a **different** ad's story, the story of `ad_id` is deleted (status 4) and its items disabled. Body: `ad_id`, `phones`, `ip`, `created_by_admin`. Returns "There are no Changes Required" when no other story uses the phones.

#### `POST /update/suspend` and `POST /update/reactivate`

Suspend an active story (items become status 5) or reactivate a suspended one.

Body: `ad_id`, `ip`, and `user_id` (or `created_by_admin`). Errors: 451, 484, 459, 485 (wrong current status).

#### `POST /update/{storyid}/reactivate/{itemid}`

Reactivates an expired item for another day and resets its likes. Body: `ip`, `created_by_admin`, `user_id` for non-admin calls.

Returns `data`: `time_left`, `item_expire`, `item_id`. Errors: 459, 470 (not active or outside the 2-day window), 479 (10 active items), 483.

### Management

Admin screens. Every call needs `ip` (error 468) and `created_by_admin` (error 475).

#### `POST /management/pending`

Body: `ip`, `created_by_admin`. `data`: stories that have pending items, each listing only its pending items.

#### `POST /management/active`

Body: `ip`, `created_by_admin`, and optional filters `city`, `provincia`, `user_id`, `ad_id`, `expiration_min`, `expiration_max`. `data`: the matching stories with their items. See [Known issues](#known-issues) about the date filters.

#### `POST /management/{storyid}/getstory`

Body: `ip`, `created_by_admin`. Errors: 459, 460.

#### `POST /management/{storyid}/approve`

Body: `ip`, `created_by_admin`, `items: [{ "item_id", "item_status" }]` where `item_status` 1 approves and 2 denies. The story becomes approved when at least one item is approved. Errors: 451, 459, 467, 468.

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

Body: `code` (item code), `ip`. Records a view and remembers it for the IP until the item expires. Returns `data`: `itemid`, `code`. Error: 470.

#### `POST /like`

Body: `code`, `ip`. Likes the item, or removes the like when this IP already liked it. Returns `data`: `itemId`, `storyId`, `action` (`add` or `remove`). Errors: 470, 463.

### Queue

#### `POST /api/send-async`

Body: `{ "message": "text" }`. Dispatches an `AsyncMessage` and returns `{"status":"Async message sent"}`. It is a test endpoint, see [Known issues](#known-issues).

**Changing media links through the queue.** The consumer reads the queue `stories_path_change` (exchange `stories_path_change`, type `direct`) of `MESSENGER_TRANSPORT_DSN`. The main system publishes a JSON message:

```json
{ "oldpath": "/media/old.mp4", "newpath": "/media/new.mp4" }
```

For every item whose `item_link` equals `oldpath`, the consumer sets `newpath`, records a history row and refreshes the Redis lists if the item is active. A message without both fields is rejected.

---

## Error codes

| Code | Meaning |
|---|---|
| 450 | Nothing changed |
| 451 | JSON empty or badly formatted |
| 452 | `ad_id` empty or not an integer |
| 453 | `user_id` empty or not an integer |
| 454 | `story_name` empty |
| 456 | `mini_image` empty |
| 459 | `storyid` empty or not found |
| 460 | No story with that id |
| 461 | Province missing |
| 463 | Bad or missing IP |
| 464 | Badly formatted item (missing key or bad `item_type`) |
| 465 | Story was rejected, create a new one |
| 466 | More than 10 active items |
| 467 | Only admins can change item status |
| 468 | IP is mandatory |
| 470 | Item not found or expired |
| 471 | No story in this province or city |
| 472 | Story cannot be reactivated in its current status |
| 473 | Story expiration outside the allowed interval |
| 474 | Not enough active items to reactivate |
| 475 | Only admins can access management |
| 476 | `ad_url` missing |
| 477 | `story_category` missing |
| 478 | `phones` missing or empty |
| 479 | Too many active items in the story |
| 480 | Phone numbers already used by another story |
| 481 | Item link does not match its `item_type` |
| 482 | New item link missing |
| 483 | Story does not belong to this user |
| 484 | `user_id` and `ad_id` are mandatory |
| 485 | Story cannot be suspended or reactivated |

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

---

## Known issues

These behaviours are in the current code and affect callers. Remove an entry when it is fixed.

- **`/management/active` ignores `expiration_min` and `expiration_max`.** Both conditions are inverted, so the filter is always "not expired yet, no upper limit".
- **`/update/{adid}/changelocation`, `/update/suspend` and `/update/reactivate` do not work with `created_by_admin` alone.** The owner filter then looks for user `-1` and finds nothing: `changelocation` returns 459, `suspend` and `reactivate` fail with 500. Send the story owner's `user_id` as well.
- **`/update/{storyid}/details` does not refresh the province list.** It calls `getStoryProvincia` without parentheses.
- **`/update/{storyid}/additems` returns 500 instead of 466** when the story would exceed 10 active items.
- **The `cat` filter in the lists does nothing.** Every story is returned whatever the category.
- **`/api/send-async` fails against the real transport.** The `async` transport serializer only accepts `ChangeMediaPathMessage`, so an `AsyncMessage` is rejected. It works only in tests, where the transport is in memory.
- **`docker-compose.yml` publishes `8086:80`**, but nginx listens on `8086` in the container. Containers on `app_shared_network` reach it on port 8086; the published port does not.
