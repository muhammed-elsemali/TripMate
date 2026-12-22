# Architecture

TripMate is a classic **server-rendered Laravel app** (MVC):

- The browser asks for a URL. Laravel runs middleware, then a controller.
- The controller asks a **service class** to do the real work. The service reads **models** from MySQL.
- A **Blade view** turns the result into HTML.

There is no JavaScript framework. A small `app.js` adds extras such as speech, favourites, copying a link and the chat. A **service worker** (`public/sw.js`) makes the app installable and gives offline access to phrases and driver cards.

GitHub and VS Code draw the diagrams below. Elsewhere, paste them into <https://mermaid.live>.

## 1. Request flow and services

```mermaid
flowchart TD
    Browser["Phone browser / installed PWA"] -->|HTTPS request| SW["Service worker<br/>public/sw.js"]
    SW -->|online| MW
    SW -.->|offline| Cache[("Browser cache<br/>phrases, driver cards,<br/>CSS/JS/fonts, offline page")]

    subgraph Laravel
        MW["Middleware (web group)<br/>SecurityHeaders → session → CSRF<br/>→ SetLocale → auth / guest / admin → throttle"]
        MW --> R["routes/web.php"]
        R --> C["Controllers<br/>Home, Place, Plan, Trip, PublicTrip,<br/>Driver, Phrase, Assistant, Auth, Admin\\*"]
        C -->|validate| FR["Form Requests<br/>SaveTripRequest, LoginRequest,<br/>Admin\\PlaceRequest …"]
        C -->|authorize| POL["TripPolicy<br/>Gate access-admin"]

        C --> TB["TripBuilder<br/>mood → shortlist → best order"]
        TB --> RP["RoutePlanner<br/>Dijkstra on the transport graph"]
        RP --> G["Routing\\Graph<br/>hubs + links + place_hubs + place_links"]
        C --> TS["TripSaver / TripSnapshot<br/>plan → JSON"]
        C --> DC["DriverCard + Support\\Turkish<br/>Turkish sentence for the driver"]
        C --> AI["AssistantInterface"]
        AI --> RBA["RuleBasedAssistant<br/>TextMatcher + EntityFinder"]
        RBA --> TB
        RBA --> RP
        C --> TGB["TransportGraphBuilder<br/>(admin edits, seeders)"]

        C --> V["Blade views<br/>layouts/app, components/trip-timeline …"]
        G --> M["Eloquent models"]
        TB --> M
        TS --> M
        TGB --> M
    end

    M --> DB[("MySQL")]
    V -->|HTML + app.css + app.js| Browser
```

**Where to look**

| Part | Folder |
|---|---|
| Middleware | `app/Http/Middleware` (SetLocale, SecurityHeaders, EnsureAdmin) |
| Controllers | `app/Http/Controllers`, `app/Http/Controllers/Admin` |
| Validation | `app/Http/Requests` |
| Who may do what | `app/Policies/TripPolicy.php`, `AppServiceProvider` (gate + rate limits) |
| Business logic | `app/Services` (TripBuilder, RoutePlanner, TripSaver, DriverCard, Assistant/…) |
| Small helpers | `app/Support` (Geo, Fare, Duration, Turkish, SearchText, Icons, SafeBack) |
| Settings you may change | `config/tripmate.php`, `config/moods.php`, `config/assistant.php`, `config/turkish.php` |
| Content | `database/seeders/data/*.php` (places, transport, phrases) |
| Console commands | `app/Console/Commands` (transport:check, routes:sample, tripmate:benchmark, admin:make …) |

The assistant is hidden behind `AssistantInterface`. To plug in an LLM later, write a new class that implements it and change `assistant` in `config/tripmate.php`. No controller needs to change.

## 2. Database (ER diagram)

Every table with user-facing text has `_ar`, `_tr` and `_en` columns.

```mermaid
erDiagram
    users ||--o{ trips : "owns"
    users ||--o{ admin_actions : "made (null if user deleted)"
    users ||--o{ sessions : "has"

    places ||--o{ place_hubs : "reached via"
    hubs   ||--o{ place_hubs : "serves"
    hubs   ||--o{ links : "from_hub_id"
    hubs   ||--o{ links : "to_hub_id"
    places ||--o{ place_links : "from_place_id"
    places ||--o{ place_links : "to_place_id"

    users {
        bigint id PK
        string name
        string email UK
        string password "bcrypt hash"
        string locale "ar / tr / en"
        bool is_admin "not fillable"
    }
    trips {
        bigint id PK
        bigint user_id FK
        string title
        string public_token UK "40 random chars"
        bool is_shared
        json plan "TripSnapshot: stops, legs, totals"
        json query "options to plan again"
    }
    places {
        bigint id PK
        string slug UK
        string category
        string area
        decimal lat
        decimal lng
        string price_level "free / low / medium / high"
        int visit_minutes "approximate"
        bool family_friendly
        bool indoor
        bool featured
        timestamp last_verified_at
        string name_ar_tr_en
        text summary_description_tip_ar_tr_en
    }
    hubs {
        bigint id PK
        string slug UK
        string name_ar_tr_en
        string type "tram, metro, ferry, marmaray, funicular, bus_hub"
        decimal lat
        decimal lng
        string district
    }
    links {
        bigint id PK
        bigint from_hub_id FK
        bigint to_hub_id FK
        string mode "walk, tram, metro, ferry, boat, bus, marmaray, funicular"
        string line_label "M2, F1, Eminönü – Kadıköy …"
        int minutes
        int reverse_minutes "uphill way back"
        decimal fare_units
        bool bidirectional
        bool needs_check
    }
    place_hubs {
        bigint place_id FK
        bigint hub_id FK
        string mode "walk, or a ride for special access"
        int minutes
        int reverse_minutes
        decimal fare_units
        bool needs_check
    }
    place_links {
        bigint from_place_id FK
        bigint to_place_id FK
        int minutes "direct walk"
        int reverse_minutes
    }
    phrases {
        bigint id PK
        string slug UK
        string category
        int sort
        string text_tr "spoken by speechSynthesis"
        string text_ar
        string text_en
        string pronunciation_ar
        string pronunciation_en
    }
    assistant_gaps {
        bigint id PK
        string text "unanswered question, no user id"
        string locale
        timestamp created_at
        timestamp handled_at
    }
    admin_actions {
        bigint id PK
        bigint user_id FK
        string action
        string subject_type
        bigint subject_id
        string summary
        timestamp created_at
    }
```

Laravel's own tables (`password_reset_tokens`, `cache`, `jobs`, `failed_jobs`) are not drawn.

## 3. Key design choices

- **Snapshot, not live join.** A saved trip stores its plan as JSON (`trips.plan`). If an admin edits a place later, old trips do not change, and shared links stay stable.
- **Graph in memory.** The transport graph is small (28 hubs, 46 links), so `RoutePlanner` loads it once per request (about 4 ms) and runs Dijkstra in PHP. See `docs/evaluation.md`.
- **Approximate everything.** Times and fares are marked "approximate". Fares are stored as *fare units* × one price in `config/tripmate.php`, so one number changes all prices.
- **Insert-only seeders.** `db:seed` never overwrites admin edits. Use `content:reset` on purpose.
