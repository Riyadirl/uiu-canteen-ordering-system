# UIU Canteen Ordering System

**Campus food ordering for United International University — students order, canteen owners manage menus and orders, delivery staff complete deliveries, admins oversee it all.**

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4) ![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3) ![SQLite](https://img.shields.io/badge/SQLite-zero--setup-003B57) ![MySQL](https://img.shields.io/badge/MySQL-optional-4479A1)

## Contents

- [Live demo](#live-demo)
- [Features by role](#features-by-role)
- [Demo accounts](#demo-accounts)
- [Real accounts vs demo mode](#real-accounts-vs-demo-mode)
- [Tech stack](#tech-stack)
- [Architecture](#architecture)
- [Run locally](#run-locally)
- [Deployment](#deployment)
- [Project structure](#project-structure)
- [Security](#security)
- [Roadmap & limitations](#roadmap--limitations)

## Live demo

> **Live link: https://uiu-canteen.onrender.com** — explore instantly, no sign-up needed (one-click demo student / owner / admin / delivery), or register a real account. Render free tier — first load after idle can take ~30–60 seconds while the service wakes; demo data resets on redeploy.

The menu is public — no login wall. From the landing page you can browse food, fill a cart, and use the one-click **Explore as Demo Student / Canteen Owner / Admin / Delivery** buttons to see every part of the project within a couple of clicks. Real **Register / Login** are right beside them.

## Features by role

**Everyone (no login needed)**
- Landing page with today's menu, full menu browsing and search
- Guest cart (add / update quantity / remove); login only at checkout, cart is preserved

**Student (`for_order`)**
- Real registration + login, profile editing, password change
- Checkout with delivery location; server-side totals and stock checks
- Order history with live status; cancel a pending order (stock restored)
- Order detail page

**Canteen owner (`canteen_owner`)**
- Own canteen dashboard; add / edit / delete food items with validated image upload
- Incoming orders: pending → preparing → ready, or cancel (stock restored)

**Delivery (`delivery_man`)**
- Ready orders queue; claim a delivery, mark it complete; completed count

**Admin (`admin`)**
- Stats overview (users, foods, orders, active orders, completed revenue)
- User management — grant owner / delivery / admin roles
- Order oversight and status control; menu overview

**Order lifecycle:** `pending → preparing → ready → out_for_delivery → completed` (or `cancelled`).

## Demo accounts

Seeded automatically on first run while `DEMO_MODE=true`. One-click buttons on the landing page, nav banner and login page log into these instantly — or log in manually:

| Role | Email | Password |
|---|---|---|
| Demo Student | `student@demo.uiu.ac.bd` | `DemoStudent123!` |
| Canteen Owner | `owner@demo.uiu.ac.bd` | `DemoOwner123!` |
| Admin | `admin@demo.uiu.ac.bd` | `DemoAdmin123!` |
| Delivery | `delivery@demo.uiu.ac.bd` | `DemoDelivery123!` |

The menu (10 items with photos) and one sample “ready” order are seeded too, so every dashboard has real data immediately.

## Real accounts vs demo mode

Real **registration and login are first-class**: full validation, `password_hash` storage, hardened sessions, role guards. Public registration always creates a student account; owner/delivery/admin roles are granted by an admin (self-selected privileged roles would be a security hole).

Demo exploration is an **additional** showcase entry, controlled server-side by one flag:

```bash
DEMO_MODE=true    # default: demo buttons + demo accounts enabled (live showcase)
DEMO_MODE=false   # real deployment: demo entry disabled, only real register/login
```

With `DEMO_MODE=false`, demo buttons disappear, the demo login route returns 403, and demo accounts cannot log in even with their passwords.

## Tech stack

| Layer | Technology |
|---|---|
| Frontend | PHP templates, Bootstrap 5, Font Awesome, custom CSS in `assets/css/` |
| Backend | PHP 8.3, PDO with prepared statements everywhere |
| Database | SQLite by default (auto-created + seeded, zero setup); MySQL via `DB_DSN` |
| Auth | PHP sessions (HttpOnly, SameSite=Lax, regenerated on login), CSRF tokens |
| Deploy | Docker (`php:8.3-cli-alpine`) on Render free tier via `render.yaml` Blueprint |

## Architecture

```mermaid
flowchart LR
    Visitor[Visitor / Student] -->|browse menu, guest cart| Web[PHP pages<br/>index + pages/]
    Owner[Canteen Owner] --> Web
    Delivery[Delivery] --> Web
    Admin[Admin] --> Web
    Web -->|PDO prepared statements| DB[(SQLite default<br/>or MySQL via DB_DSN)]
    Web --> Uploads[Food image uploads<br/>validated, random names]
```

One PHP service serves pages, static assets and uploads; `config/config.php` is the bootstrap (session, CSRF, role guards, PDO, schema migration + seed). `router.php` adapts PHP's built-in server for local/Docker use.

## Run locally

**Option A — zero setup (SQLite), PHP 8.1+:**

```bash
git clone https://github.com/Riyadirl/uiu-canteen-ordering-system.git
cd uiu-canteen-ordering-system
php -S localhost:8000 -t . router.php
# open http://localhost:8000 — database + demo data are created on first load
```

**Option B — XAMPP + MySQL:**

1. Put the project in `htdocs`, start Apache + MySQL.
2. Create a database named `uiucos` (tables auto-create on first load; `db/uiucos.sql` is provided if you prefer manual import).
3. Set environment variables for Apache/PHP: `DB_DSN=mysql:host=localhost;dbname=uiucos;charset=utf8mb4`, `DB_USER=root`, `DB_PASS=` (your MySQL password).
4. Open `http://localhost/uiu-canteen-ordering-system/`.

Environment variables are documented in [`.env.example`](.env.example).

## Deployment

**Render (free, one click):**

1. Push this repo to GitHub.
2. Render dashboard → **New → Blueprint** → connect the repo → **Apply** (`render.yaml` defines one free Docker web service with a `/health.php` health check).
3. When the deploy finishes, the service URL is the live demo — add it to [Live demo](#live-demo) above.

Free-tier caveats: the disk is ephemeral, so the SQLite database and uploaded images **reset on every redeploy/restart**, and the service spins down when idle. Perfect for a demo. For real use: set `DEMO_MODE=false`, point `DB_DSN`/`DB_USER`/`DB_PASS` at a managed MySQL database, and use persistent storage for uploads.

**Docker anywhere:**

```bash
docker build -t uiu-canteen .
docker run -p 10000:10000 -e DEMO_MODE=true uiu-canteen
# http://localhost:10000
```

## Project structure

```
index.php                  Public landing + today's menu + demo entry
health.php                 Health check (JSON)
router.php                 Built-in-server router (local/Docker)
config/config.php          Bootstrap: session, CSRF, guards, PDO, migrate + seed
includes/nav.php           Shared nav + demo banner + flash messages
includes/footer.php        Shared footer
includes/upload.php        Validated food-image upload helper
pages/
  login.php register.php   Real auth (prominent, first-class)
  demo.php logout.php      One-click demo entry (DEMO_MODE) / logout
  userHome.php             Public menu + search + add to cart
  cart.php                 Cart + checkout (server-side totals/stock)
  user_dashBoard.php       Student order history + cancel
  order.php                Order details (owner/staff visibility rules)
  profile.php              Profile + password change
  canteenOwnerHome.php     Owner menu management
  add_food.php edit_food.php delete_food.php
  ownerOrders.php          Owner order pipeline
  adminHome.php            Admin stats, users, orders, menu
  dHome.php                Delivery queue (claim → complete)
  aboutUs.php
assets/css/ assets/images/ Styles and food photos (uploads/ for owner images)
db/uiucos.sql              Optional MySQL schema (no user data)
Dockerfile render.yaml     Live deployment packaging
```

## Security

- Prepared statements everywhere — no string-interpolated SQL
- `password_hash` / `password_verify`; rehash on login when needed
- Session cookie HttpOnly + SameSite=Lax (+ Secure behind HTTPS), ID regenerated on login
- Role guards on every protected page/action; students only see their own orders
- CSRF tokens on every state-changing form; state changes are POST-only
- All output escaped with `htmlspecialchars`
- Uploads validated by real image type + 2 MB cap, stored under random names
- No credentials in code — configuration comes from environment variables
- Public registration cannot self-grant owner/delivery/admin roles

## Roadmap & limitations

- Online payment (bKash/card) — orders are currently cash-on-delivery style
- Email verification and password reset
- Multiple canteens per owner and per-canteen delivery assignment
- Persistent database/uploads for production (managed MySQL + object storage)
- Automated test suite in CI

---

Built as a university canteen ordering project at United International University, Dhaka.
