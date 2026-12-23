# TripMate

**Istanbul, in your language.** TripMate is a travel web app for Arabic, Turkish and English speakers who visit or study in Istanbul. You can install it on your phone as a PWA. It started as a university graduation project.

![TripMate home page in Arabic](docs/screenshots/home-desktop.jpg)

| Home (Arabic) | Trip plan | Travel phrases |
|---|---|---|
| ![Home page on a phone](docs/screenshots/home-mobile.jpg) | ![A planned day on a phone](docs/screenshots/plan-mobile.jpg) | ![Travel phrases on a phone](docs/screenshots/phrases-mobile.jpg) |

<details>
<summary>More screenshots</summary>

![Places in Istanbul](docs/screenshots/places-desktop.jpg)

![A planned day](docs/screenshots/plan-desktop.jpg)

</details>

**Tech stack:** Laravel 13, PHP 8.4, MySQL, Blade, plain CSS and vanilla JavaScript. 280 automated tests.

What you can do:

- **Places:** 24 famous places, with search and filters.
- **Plan a trip:** choose a mood (calm, family, budget, food, history) and a time. You get a timed plan with transport between the stops.
- **My trips:** save plans and share them with a public link.
- **Show the driver:** a full-screen card in big Turkish letters for a taxi or bus driver. It works offline.
- **Travel phrases:** 69 Turkish phrases with tap-to-hear. They work offline.
- **Airports:** "I just landed" and "Going to the airport" for Istanbul Airport (IST) and Sabiha Gökçen (SAW), with a "leave by" helper and an offline arrival guide. Sources: `docs/airports-sources.md`.
- **Route:** from A to B with a preference, and "arrive by" → when to leave.
- **My base and "who are you?":** save your hotel, dorm, university or office area as the default start; students get "cheapest" first, business travellers "fastest".
- **Guides:** short guides for students, business travellers and visitors. Every point shows its official source and when it was checked (`docs/guides-sources.md`).
- **Assistant:** ask simple questions ("how do I get from A to B?", "from my base to Galata Tower").
- **Admin:** edit places, phrases and guides without touching code.

All times and prices are **approximate**.

---

## 1. What you need

| Tool | Version | Check with |
|---|---|---|
| PHP | 8.4.1 or newer, with the GD extension | `php -v` |
| Composer | 2.x | `composer -V` |
| MySQL | 8 or newer | `mysql --version` |
| Git | any | `git --version` |

There is **no Node.js** and no build step.

On a Mac with Homebrew:

```bash
brew install php mysql composer
brew services start mysql
```

## 2. First-time setup

```bash
git clone https://github.com/muhammed-elsemali/TripMate.git
cd TripMate
composer install
cp .env.example .env
php artisan key:generate
```

Create the database. It is called `tripmate` and uses the `root` user with no password, as in `.env.example`:

```bash
mysql -u root -e "CREATE DATABASE tripmate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

If your MySQL user or password is different, change the `DB_…` lines in `.env`.

Create the tables and add the places, transport and phrases:

```bash
php artisan migrate --seed
```

Start the app:

```bash
php artisan serve
```

Open <http://localhost:8000>. The app opens in Arabic. Switch the language with the 文A menu.

## 3. Everyday commands

| Command | What it does |
|---|---|
| `php artisan serve` | start the app on <http://localhost:8000> (stop with `Ctrl + C`) |
| `php artisan test` | run all automatic tests (they use a separate in-memory database, so your data is safe) |
| `php artisan transport:check` | check the transport data for mistakes |
| `php artisan routes:sample` | print 10 sample routes and save them to `docs/route-validation.md` |
| `php artisan tripmate:benchmark` | measure planning speed (numbers in `docs/evaluation.md`) |
| `php artisan admin:make you@example.com` | make a registered user an admin |
| `php artisan admin:remove you@example.com` | take admin rights away |
| `php artisan assistant:gaps` | list questions the assistant could not answer |

## 4. Where things are

| Path | What |
|---|---|
| `routes/web.php` | every URL of the app |
| `app/Http/Controllers` | what each URL does |
| `app/Http/Requests` | form validation |
| `app/Http/Middleware` | language (`SetLocale`), safety headers (`SecurityHeaders`), admin check (`EnsureAdmin`) |
| `app/Services` | the real logic: `RoutePlanner`, `TripBuilder`, `TripSaver`, `DriverCard`, `Assistant/…` |
| `app/Support` | small helpers (Turkish grammar, durations, fares, search) |
| `config/tripmate.php`, `config/moods.php` | settings you may change (fare price, moods, trip limits) |
| `database/seeders/data` | **the content**: places, transport lines, phrases |
| `resources/views` | Blade templates (`layouts/app.blade.php` is the shared layout) |
| `lang/ar.json`, `lang/tr.json`, `lang/en.json` | all UI text in three languages |
| `public/css/app.css` | the design (colours and fonts are variables at the top) |
| `public/js/app.js` | small JavaScript (speech, favourites, chat, copy link) |
| `public/js/fx.js` | small 3D effects for a computer with a mouse (Home, places) |
| `public/images` | photos of the places and the Home photo |
| `public/manifest.webmanifest`, `public/sw.js` | PWA: install on the phone, offline pages |
| `tests/` | automatic tests |
| `docs/` | architecture, security, evaluation, sources |

**Adding UI text:** write the English text in the view, for example `{{ __('Places') }}`. Then add the same key with its translation to **all three** files in `lang/`.

### Photos

Each place can have two files in `public/images/places`: `{slug}.jpg` (about 1280 px wide) and `{slug}-sm.jpg` (about 640 px wide). If they are missing, the app shows its own drawing.

The photos come from Wikimedia Commons under free licences (Public domain, CC0, CC BY, CC BY-SA). They were resized and compressed, and some were cropped. The author, licence and source page of every photo are listed in `docs/photo-sources.md`. Photos under CC BY-SA stay under the same licence.

### Design

Emerald + tangerine, plain CSS. All colours, sizes and fonts are variables at the top of `public/css/app.css`.
Rules, contrast table and motion: `docs/design.md`. After a CSS or JS change nothing needs to be built: just reload the page.

## 5. Documentation

| File | What |
|---|---|
| `docs/architecture.md` | how the app is built (diagrams) |
| `docs/security.md` | routes, protections and the security review |
| `docs/evaluation.md` | measured speed and data numbers |
| `docs/route-validation.md` | 10 sample routes to compare with Google Maps / Moovit |
| `docs/airports-sources.md` | official airport sources, and what is not confirmed |
| `docs/guides-sources.md` | official sources of the guides, and what was left out |
| `docs/design.md` | colours, contrast numbers, motion |
| `docs/photo-sources.md` | author and licence of every photo |

## 6. Admin area

The admin is at `/admin`. Nobody is an admin at first, and everybody else gets a normal "Page not found".

```bash
php artisan admin:make you@example.com     # the user must register in the app first
php artisan admin:remove you@example.com
```

In the admin you can:

- edit places, phrases and guides (every guide item needs a source link or "Needs check");
- press **"Mark as verified today"** (the place page then shows "Last checked: …");
- read the questions the assistant could not answer;
- see the transport graph and the users (read only).

Every change is logged in "Recent changes".

## 7. Seeding and your edits

- `php artisan migrate --seed` and `php artisan db:seed` only **add missing** places and phrases (by slug). Places and phrases you edited in the admin are **never overwritten**. The transport graph is rebuilt from the current places.
- The seeders **never create users or admins**.
- To restore the data files on purpose (this **overwrites admin edits**):

```bash
php artisan content:reset            # asks first; keeps places/phrases created in the admin
php artisan content:reset --prune    # also deletes places/phrases that are not in the data files
```

## 8. Share for testing (temporary https link)

This lets a friend try TripMate on their own phone through a Cloudflare quick tunnel. It is free and needs no account.

```bash
brew install cloudflared        # once
scripts/share.sh                # prints https://<random-words>.trycloudflare.com
```

Stop your normal `php artisan serve` first, because port 8000 must be free. Stop sharing with `Ctrl + C`.

The script uses a separate settings file, `.env.share`, with `APP_DEBUG=false`, secure cookies and a **separate database** `tripmate_share`. It never changes your `.env`.

> **Warnings:** the link changes every time. It works only while your Mac is awake. **Anyone with the link** can open the app, so use **fake data only**.

## 9. Going to a real server (production)

Use `.env.production.example` as the starting point. It sets `APP_ENV=production`, `APP_DEBUG=false` and secure cookies. Then:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate          # only the first time
php artisan migrate --seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Run `php artisan optimize:clear` after every change to `.env` or the code, then cache again. The app was tested with all three caches on (see `docs/evaluation.md`).

The site **must use https**. The service worker and "Install app" do not work on plain http, except on `localhost`.

## 10. Lighthouse (speed, accessibility, PWA score)

No Lighthouse score has been measured yet. To measure one yourself:

1. Open the app in **Chrome**. Use the share link (https) or `http://localhost:8000`.
2. Use an **Incognito window**, so extensions do not change the result.
3. Open DevTools (`Cmd + Option + I`) and go to the **Lighthouse** tab.
4. Choose **Mobile** and the categories **Performance, Accessibility, Best practices, SEO**, then press **Analyze page load**.
5. Do it for `/`, `/places`, `/plan/result?...` and `/phrases`. Save each report: ⋮ menu → "Save as HTML".
6. Write the real numbers and the date in `docs/evaluation.md`.

Scores on `localhost` are not the same as on a real server, so say which one you measured.

## 11. Tests

```bash
php artisan test
```

All tests must pass before every commit. They cover:

- accounts and languages;
- places, route planning and trip planning;
- trip ownership (other people's trips → 404) and sharing;
- the driver card and the phrases;
- the assistant and the admin;
- security headers and rate limits;
- the number of database queries;
- the PWA files;
- the quick route, "my base", the traveller type and the guides;
- the photos of the places.

## Author

Built by **Muhammed El Semali** — [GitHub](https://github.com/muhammed-elsemali) · [LinkedIn](https://www.linkedin.com/in/muhammed-elsemali)
