# Evaluation: measured numbers

All numbers below were **measured** on 2026-12-05, not estimated.

- **Computer:** MacBook with Apple M4 (arm64), macOS.
- **Software:** PHP 8.6.0 (Homebrew), MySQL (Homebrew), Laravel 13, local `php artisan serve`.
- **Data:** the seeded data in the `tripmate` database.

Measure again yourself with:

```bash
php artisan tripmate:benchmark                 # half day, from Hagia Sophia, 20 runs per mood
php artisan tripmate:benchmark --time=full     # full day
php artisan test
```

Times change a little between runs (±10%) and depend on the computer.

## 1. Data size

| What | Count |
|---|---|
| Places | 24 |
| Hubs (stations, piers, squares, 2 airports) | 31 |
| Links (transport and walking edges between hubs) | 54 |
| Travel phrases | 69 (10 airport) |
| Moods | 5 (calm, family, budget, food, history) |

## 2. Plan build time per mood

This is the time for one full trip plan, as one web request does it. Each run creates a **new** planner, so it includes loading the transport graph from MySQL. The plan starts at Hagia Sophia with the "fastest" preference. Each mood was run 20 times.

**Half day (240 min budget)**

| Mood | Average ms | Fastest ms | Slowest ms | Stops |
|---|---|---|---|---|
| calm | 10.3 | 9.4 | 11.7 | 3 |
| family | 24.6 | 23.7 | 25.3 | 2 |
| budget | 53.3 | 51.7 | 54.5 | 4 |
| food | 8.1 | 7.5 | 8.3 | 2 |
| history | 15.2 | 14.7 | 15.8 | 2 |

**Full day (480 min budget)**

| Mood | Average ms | Fastest ms | Slowest ms | Stops |
|---|---|---|---|---|
| calm | 11.7 | 10.7 | 13.0 | 5 |
| family | 110.8 | 109.1 | 112.4 | 5 |
| budget | 111.5 | 110.3 | 113.2 | 5 |
| food | 11.0 | 9.9 | 11.5 | 5 |
| history | 93.2 | 92.0 | 95.1 | 4 |

The slowest case is about **0.11 seconds**. Moods that fit many places (family, budget) are slower, because TripBuilder tries every order of 2 to 5 stops from a shortlist of 8 places.

## 3. Route between every pair of places

There are 24 × 23 = **552 ordered pairs**. Each was planned with each of the 3 preferences, using one planner with the graph loaded once.

| Preference | Total ms (552 routes) | Per route ms | Routes found |
|---|---|---|---|
| fastest | 64.5 | 0.117 | 552 / 552 |
| cheapest | 55.3 | 0.100 | 552 / 552 |
| least_walking | 77.5 | 0.140 | 552 / 552 |

Loading the transport graph from MySQL once takes about **4 ms**. Every pair has a route. This shows the graph is connected; it does **not** show that each route is correct. For that, compare `docs/route-validation.md` with Google Maps or Moovit.

## 4. Database queries per page (N+1 check)

These counts come from `tests/Feature/QueryCountTest.php`, as a logged-in admin with 3 saved trips. The session and auth queries are not counted. The test fails if a page goes over its limit, or if `/trips` makes more queries when there are more trips.

| Page | Queries |
|---|---|
| `/` | 1 |
| `/places` | 1 |
| `/places/{slug}` | 2 |
| `/trips` | 1 |
| `/trips/{id}` | 1 |
| `/plan/result` | 10 (places + transport graph; the same for any plan) |
| `/phrases` | 1 |
| `/driver/{destination}` | 1 |
| `/admin` | 7 (counts for the dashboard) |
| `/admin/places`, `/admin/phrases`, `/admin/gaps`, `/admin/users` | 1 each |
| `/admin/transport` | 7 |

No N+1 problem was found, so no code change was needed.

## 5. Caches (production speed-up)

These commands were run, then every main page was opened. All pages answered correctly: 200, or a redirect or 404 where expected. Then the caches were cleared with `php artisan optimize:clear`.

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 6. Automatic tests

| | |
|---|---|
| Tests | **280** |
| Assertions | 19 819 |
| Result | all passed |
| Time | about **17 s** (`php artisan test`, in-memory SQLite) |

## 7. Not measured (be honest in the presentation)

- **Lighthouse scores**: not measured. See README → "Lighthouse" for how to run it.
- Real phone speed over mobile internet: not measured.
- Many users at the same time (load test): not measured.
- Route accuracy against reality: checked by hand only for the 10 routes in `docs/route-validation.md`.
