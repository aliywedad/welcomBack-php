# Technical Requirements (`requirment.md`) — Surfrider (Sujet 3) in Pure PHP

> **Project Goal:** Build the **Sujet 3 — Surfrider (*Suivre l'activité des surfeurs et l'exposition à leur milieu*)** web application in **100% Pure PHP from scratch** to qualify for both the **2026 National Subject** and **[Re-bienvenue au PHP](https://www.nuitdelinfo.com/defis/01a1d3ab-7a57-7cae-89f3-378b38dde48e)** (with optional zero-JS compatibility for **EROOM**, **curl-moi ça**, **Conforme by design**, and **Prends tes ailes !**).

---

## 1. Strict Hard Constraints (Non-Negotiable)

| Constraint | Requirement | Forbidden |
|---|---|---|
| **Backend Language** | **PHP 8.2+** (native standard library + PDO) | Node.js, Python, Go, Ruby backends |
| **PHP Frameworks** | **None (PHP from scratch)** | Laravel, Symfony, Slim, CodeIgniter, CakePHP, Yii |
| **Client-Side JS** | **0 bytes of JavaScript** | `<script>`, `onclick`/`onchange` inline handlers, React, Vue, jQuery, Alpine, Bootstrap JS, Chart.js |
| **Frontend Markup/Style** | Semantic **HTML5** + hand-written **CSS3** + PHP-generated **inline `<svg>`** | External CSS/JS CDNs (no Tailwind CDN, no Google Fonts, no external JS trackers) |
| **Database** | **PDO + SQLite3** (`data/surfrider.sqlite`) or MySQL/PostgreSQL | External ORMs (Doctrine, Eloquent) |

---

## 2. Environment & Tooling Requirements

> **Note:** `php` CLI is not currently installed in this local Linux environment (`php: command not found`). Before coding/testing locally, install PHP + SQLite extension or use the official PHP Docker image.

- **Local Development Option A (Linux packages):**
  - `php` (>= 8.2)
  - `php-sqlite3` (`pdo_sqlite` extension enabled)
  - `php-curl` (for fetching live marine/weather APIs)
  - `php-mbstring` (for UTF-8 string & terminal 80-column formatting)
  - Run locally with: `php -S 0.0.0.0:8080 -t public`
- **Local Development Option B (Docker):**
  - `php:8.3-apache` or `php:8.3-cli` with `pdo_sqlite` + `mbstring`
- **Production Hosting (Required before Friday 08:01):**
  - Any persistent public PHP hosting (VPS with Nginx + PHP-FPM / Apache, PaaS supporting PHP, or containerized PHP app).
  - Writable `data/` directory for `surfrider.sqlite` (with proper permissions `0750` / `0640` outside `public/`).

---

## 3. Recommended Project Structure (Pure PHP from Scratch)

Keep `public/` as the web document root so database files, source logic, and templates are never exposed directly over HTTP:

```text
nuit-26/
├── public/                     # Web root (only public entrypoints & static CSS/SVG)
│   ├── index.php               # Front controller / router
│   └── assets/
│       └── style.css           # Hand-written CSS3 (self-hosted, zero external fonts)
├── src/
│   ├── config.php              # Constants, DB path, EROOM thresholds
│   ├── db.php                  # PDO SQLite singleton + auto-migration schema
│   ├── marine_api.php          # PHP cURL fetcher + SQLite/file cache for spot conditions
│   ├── svg_charts.php          # Pure PHP functions generating inline <svg> charts
│   ├── terminal_view.php       # (Optional: curl-moi ça) 80-col UTF-8/ANSI renderer
│   └── eroom.php               # (Optional: EROOM) output-buffer byte tracker
├── templates/
│   ├── layout.php              # Shared header/nav/footer + EROOM/privacy footer
│   ├── home.php                # Spot explorer & pre-session surf conditions
│   ├── spot.php                # Single spot forecast + recent waterman reports
│   ├── log_form.php            # Post-session Surfrider logging form
│   ├── dashboard.php           # Surfrider analytics, filters & SVG visualizations
│   └── legal.php               # (Optional: Conforme by design) Mentions légales & RGPD
├── data/
│   └── surfrider.sqlite        # SQLite database (gitignored or seeded on startup)
├── defi.md
└── requirment.md
```

---

## 4. Database Schema Requirements (SQLite via PDO)

Auto-create tables on boot (`CREATE TABLE IF NOT EXISTS`) and seed 6–10 real French surf spots (e.g., Biarritz Côte des Basques, Anglet, Hossegor La Gravière, Lacanau, La Torche, Crozon, Étretat) so the site works immediately on first load:

1. **`spots`**
   - `id` (INTEGER PK)
   - `slug` (TEXT UNIQUE)
   - `name` (TEXT) — e.g., *Côte des Basques*
   - `city` (TEXT) — e.g., *Biarritz*
   - `lat`, `lon` (REAL) — for marine weather API lookup
   - `seabed_type` (TEXT) — *sable*, *rocher*, *reef* (*fond marin*)
   - `cached_forecast_json` (TEXT), `forecast_updated_at` (TEXT)
2. **`sessions`** (Exact Surfrider fields)
   - `id` (INTEGER PK)
   - `spot_id` (INTEGER FK -> `spots.id`)
   - `waterman_name` (TEXT)
   - `session_date` (TEXT `YYYY-MM-DD`)
   - `start_time` (TEXT `HH:MM`)
   - `end_time` (TEXT `HH:MM`)
   - `duration_minutes` (INTEGER — computed server-side in PHP!)
   - `swimmers_count` (INTEGER DEFAULT 0)
   - `nautical_users_count` (INTEGER DEFAULT 0)
   - `boats_fishing` (INTEGER DEFAULT 0)
   - `boats_leisure` (INTEGER DEFAULT 0)
   - `boats_sailing` (INTEGER DEFAULT 0)
   - `products_used` (TEXT — JSON array or comma-separated: *Crème solaire, Parfum/Déodorant, Crème hydratante, Maquillage, Essence, Cigarette, Engrais/pesticides, Peintures, Autre*)
   - `pollution_observed` (TEXT — none / bacteriological / chemical / macro-waste + details)
   - `health_symptoms` (TEXT — optional: *aucun, otite, gastro-entérite, irritation cutanée*)
   - `notes` (TEXT)
   - `created_at` (TEXT)
3. **`page_views`** *(Optional — for Conforme by design server-side analytics)*
   - `id` (INTEGER PK), `path` (TEXT), `viewed_at` (TEXT) — **store zero IP addresses or tracking cookies**.

---

## 5. Functional & UI Requirements

### A. Pre-Session Surf Utility (Motivates Surfers to Use the App)
- Fetch real swell height, wave period, wind speed/direction, and sea temperature from a free no-key API (e.g. **Open-Meteo Marine API**: `https://marine-api.open-meteo.com/v1/marine`) via PHP `curl` with a **30-minute SQLite cache** (with graceful static fallback if offline/rate-limited).
- Display surfability + **water quality risk indicator** based on recent waterman pollution reports & rain/runoff rules.

### B. Post-Session Waterman Form (Zero JS)
- Standard `<form method="POST" action="/log">` using HTML5 native validation (`required`, `type="date"`, `type="time"`, `type="number" min="0"`).
- Server-side PHP validation & automatic `duration_minutes` calculation (`strtotime($end) - strtotime($start)`).
- Post/Redirect/Get (PRG) pattern with flash confirmation stored in `$_SESSION`.

### C. Surfrider Dashboard & Data Export
- Filterable report view via `GET` query params (`?spot=...&from=...&to=...`).
- **Pure PHP Inline `<svg>` Charts** (zero JS):
  - Bar chart: Sessions & exposure hours per spot
  - Bar chart: Most common products used before entering the water & pollution sightings
- **Export Endpoints:**
  - `GET /export?format=csv` → `Content-Type: text/csv; charset=utf-8` + `Content-Disposition: attachment`
  - `GET /export?format=json` → `Content-Type: application/json; charset=utf-8`

### D. Pure-CSS Interactivity & Accessibility (Zero JS)
- Expandable sections / help panels: `<details><summary>`
- Pure-CSS subtle ocean wave / card hover animations (`@keyframes` wrapped in `@media (prefers-reduced-motion: no-preference)`)
- High-contrast accessible color palette (WCAG AA), semantic landmarks (`<header>`, `<nav>`, `<main>`, `<footer>`), `<label for="...">` on every form input.

---

## 6. Security & Reliability Requirements

- **XSS Prevention:** Escape **every** dynamic output with `htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- **SQL Injection Prevention:** Use **PDO prepared statements** (`$pdo->prepare(...)` + `execute([...])`) for 100% of queries.
- **CSRF Protection:** Generate `$_SESSION['csrf_token'] = bin2hex(random_bytes(32))` and validate with `hash_equals()` on every `POST`.
- **Input Validation:** Whitelist spot IDs, clamp integer counts (`>= 0`), validate date/time formats strictly on the server.
- **Error Handling:** Disable raw error leaks in prod (`display_errors = 0`, log to `data/app.log`).

---

## 7. Optional Stackable Défi Hooks (All Pure PHP, Zero JS)

- **If stacking `EROOM`:**
  - Wrap responses with `ob_start()`, measure rendered HTML + linked CSS/SVG byte size, store `$_SESSION['eroom_prev']` & `$_SESSION['eroom_total']`, and render progressively lighter sobriety tiers (Tier 0 → Tier 3 ≤ $W_{\min}$) based on the session byte budget.
- **If stacking `curl-moi ça`:**
  - In `public/index.php`, check `str_contains(strtolower($_SERVER['HTTP_USER_AGENT'] ?? ''), 'curl')` or non-HTML `Accept` header; route to `src/terminal_view.php` returning `Content-Type: text/plain; charset=utf-8` formatted to ≤ 80 columns with ANSI colors and ≥ 3 routes + 1 `POST` route (note: exempt `curl` `POST` from browser session CSRF or support stateless token/command).
- **If stacking `Conforme by design`:**
  - Zero third-party scripts/fonts/iframes, server-side `page_views` counter (no cookies needed), 2 plain-link social share buttons (`<a>` share URLs without third-party SDKs), custom Legal Notice + Privacy Policy pages, and a ≤ 4-page PDF processing register.

---

## 8. Pre-Submission Verification Checklist
- [ ] Grep entire repo for `<script` and `on[a-z]+=` → **0 matches** (*Re-bienvenue au PHP*).
- [ ] Verify no PHP framework dependencies (`composer.json` absent or zero frameworks).
- [ ] Test all user flows end-to-end with JavaScript completely disabled in browser DevTools.
- [ ] Test `CSV` and `JSON` exports.
- [ ] Verify live public URL works cleanly from external network before **08:01**.
