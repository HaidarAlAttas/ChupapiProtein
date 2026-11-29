# ChupapiProtein

CSEB5223 Software Construction & Methods – Semester 1 2026/2027 – Group 01B

**Online Local Mart System** selling protein powders, bars and fitness supplements for athletes and bodybuilders.

## Group Members

1. Syed Muhammad Haidar bin Syed Ali Alattas (BSW01086687)
2. Ahmad Afif Din Bin Sazimi (BSW01086639)
3. Muhammad Thayyib bin Mohd Khairi (BSW01086551)
4. Rayyan Bin Abdul Rahman (SW0107401)

## Tech Stack (from the Lab 2 pre-construction plan)

| Part | Technology | Folder |
|---|---|---|
| Backend (REST API) | Laravel 13 (PHP 8.4.1+) | `backend/` |
| Frontend | React + Vite | `frontend/` |
| Database | PostgreSQL (runs in Docker) | `backend/docker-compose.yml` |
| Version control | Git & GitHub (feature branches + pull requests) | – |

```
ChupapiProtein/
├── backend/          Laravel API  (routes/api.php, app/Models, app/Http/Controllers/Api)
│   └── public/images/products/   product photos
├── frontend/         React app    (src/pages, src/api/api-client.js, src/App.jsx)
└── docs/             use case and class diagrams
```

## Setup (do this once on your own laptop)

### 1. Install the tools

- **PHP 8.4.1 or newer** and **Composer** – check with `php -v` and `composer -V`
  (macOS: `brew install php composer`; Windows: install from php.net and getcomposer.org)
- **Node.js** (LTS) – check with `node -v`
- **Docker Desktop** (recommended, runs the database for you) – or PostgreSQL installed yourself
- The PHP `pdo_pgsql` extension enabled (check with `php -m | grep pgsql`)
- pgAdmin (optional) if you want to look inside the database
- **Git**, and accept the GitHub collaborator invite for this repository

Tell Git who you are, using the **same email as your GitHub account** so your commits count as yours:

```bash
git config --global user.name  "Your Name"
git config --global user.email "your-github-email@example.com"
```

### 2. Get the code

```bash
git clone https://github.com/HaidarAlAttas/ChupapiProtein.git
cd ChupapiProtein
```

### 3. Start the database

**Option A – Docker (recommended).** Open Docker Desktop, then:

```bash
cd backend
cp .env.example .env          # Windows: copy .env.example .env
docker compose up -d          # starts PostgreSQL in the background
docker compose ps             # wait until STATUS says "healthy"
```

Docker creates the `ChupapiProtein` database and the `chupapi` user from the `DB_*` values in `backend/.env`.
If PostgreSQL is already installed on your laptop, set `DB_PORT=5433` in `backend/.env` first, so the two do not clash.

| Command (in `backend/`) | What it does |
|---|---|
| `docker compose up -d` | Start the database |
| `docker compose stop` | Stop it (data is kept) |
| `docker compose down -v` | Delete it and all data, for a completely fresh database |
| `docker compose exec postgres psql -U chupapi -d ChupapiProtein` | Open a SQL prompt inside the database |

To look inside with pgAdmin: host `127.0.0.1`, the `DB_PORT` from `.env`, user `chupapi`, password `chupapi_secret`.

**Option B – PostgreSQL installed on your laptop.** Create an empty database named **`ChupapiProtein`**,
then put your own PostgreSQL login in `DB_USERNAME` / `DB_PASSWORD` in `backend/.env`.

> The name has capital letters, so in plain SQL write it in double quotes: `"ChupapiProtein"`.

### 4. Run the backend (Laravel API)

```bash
cd backend
composer install
cp .env.example .env          # skip if you already created .env in step 3
php artisan key:generate
php artisan migrate --seed    # creates all tables and loads the sample data
php artisan serve             # http://127.0.0.1:8000 – keep this window open
```

After pulling teammates' work, run `php artisan migrate` again to add their new tables.

Check it works: open <http://127.0.0.1:8000/api/health> – you should see `"connected": true`.

### 5. Run the frontend (React), in a second terminal

Keep `php artisan serve` running in the first window – React needs it.

```bash
cd frontend
npm install
npm run dev                   # http://localhost:5173
```

The home page shows **System status**. Both the Laravel API and the database should say **Connected**.

## Team Workflow

1. Always start from the latest `main`:
   ```bash
   git checkout main
   git pull origin main
   git checkout -b feature/<your-module>-crud
   ```
2. Commit small steps with clear messages, e.g. `feat(product): add Product model and migration`.
3. Push your branch and open a **pull request** into `main`. Another member reviews it.
4. Merge with **"Create a merge commit"** (not squash), so every commit keeps its author.

### Shared files – only add your own lines

| File | What each member adds |
|---|---|
| `backend/routes/api.php` | Routes inside your own `// --- Module (Name) ---` block |
| `frontend/src/App.jsx` | One import, one `<NavLink>` and one `<Route>` on your marked lines |
| `backend/database/seeders/DatabaseSeeder.php` | One line calling your seeder |
| `README.md` | Your own module section below |

Never commit `.env`, `vendor/` or `node_modules/` (they are already in `.gitignore`).

## Coding Conventions (Lab 2)

| Style | Used for | Examples |
|---|---|---|
| PascalCase | Classes, models, controllers, React components | `Category`, `ProductController`, `HomePage` |
| camelCase | Methods, variables, properties | `getName()`, `loadCategories()` |
| snake_case | Database tables and columns | `low_stock_threshold`, `category_id` |
| kebab-case | Frontend file names and folders | `home-page.jsx`, `api-client.js` |

Every file starts with a short comment saying what it does and who wrote it.

## Modules (Lab 3 & 4)

| Module | Member | API routes | Page |
|---|---|---|---|
| Project skeleton | Haidar | `GET /api/health` | `/` |
| Category | Haidar | `/api/categories` | `/admin/categories` |
| Product | Afif | `/api/products` | `/admin/products` |
| Customer | Thayyib | `/api/customers` | `/admin/customers` |
| Inventory | Rayyan | `/api/inventories` | `/admin/inventory` |

### Category module (Haidar) – UC-10 Manage Product Categories

Admins group products into categories such as Protein Powders, Pre-Workout and Mass Gainers.

| Function | How it works |
|---|---|
| Create | "Add a category" form (name required, description optional) → `POST /api/categories`; the new row is highlighted in the table |
| Search | Keyword matched against the name or description (not case-sensitive), or the exact ID → `GET /api/categories/search?keyword=protein`; shows "No category found matching …" when nothing matches |
| Edit | Edit button loads the category into the form → `PUT /api/categories/{id}`; a Before / After table shows what changed |
| Delete | Delete button shows every attribute in a confirm box → `DELETE /api/categories/{id}` |
| Display | Table of all categories sorted by name → `GET /api/categories`, reloaded after every create, edit and delete |

- Table `categories`: `name` (unique, up to 100 characters), `description` (optional, up to 500), `created_at`, `updated_at`.
- `Category` model: getters and setters for the class diagram attributes, and a `matching()` search scope that holds the search criteria.
- Validation (`CategoryRequest`): name required and unique; clear messages such as "A category with this name already exists."; an unknown ID returns "Category with ID … not found."
- Sample data: the six store categories – `php artisan db:seed --class=CategorySeeder`
- Tests: `php artisan test --filter=CategoryApiTest`

### Inventory module (Rayyan) – UC-11 Manage Inventory Levels

Admins keep track of how many units of each product are in stock. A product counts as
**LOW STOCK** when its quantity is at or below its low stock threshold.

| Function | How it works |
|---|---|
| Create | Choose a product from the drop-down (loaded from `GET /api/inventories/product-options`, which also marks products that already have stock), enter quantity and threshold → `POST /api/inventories` |
| Search | Product name, brand or stock ID keyword, and/or a **Low stock only** checkbox → `GET /api/inventories/search?keyword=whey&low_stock_only=1`; shows a "No stock record found" message when nothing matches |
| Edit | Edit button fills the form → `PUT /api/inventories/{id}`; a Before / After table shows what changed |
| Delete | Delete button shows every attribute in a confirm box → `DELETE /api/inventories/{id}` (the product itself is kept) |
| Display | Table of all stock records with a red LOW STOCK label → `GET /api/inventories` |
| Restock | Restock button asks how many units arrived → `POST /api/inventories/{id}/restock` with `{ "amount": 10 }` |

- Table `inventories`: `product_id` (one record per product, deleted with its product), `quantity`, `low_stock_threshold` (default 5).
- `Inventory` model methods from the class diagram: `restock()`, `decrementStock()` (for checkout later, never goes below 0) and `isLowStock()`.
- Validation: whole numbers from 0 to 100,000; a product cannot get a second stock record; restock amount must be at least 1.
- Sample data: `php artisan db:seed --class=InventorySeeder` (run after the Product seeder).
- Tests: `php artisan test --filter=InventoryApiTest`

## Troubleshooting

| Problem | Fix |
|---|---|
| `could not find driver` | Enable `pdo_pgsql` and `pgsql` in `php.ini`, then restart the terminal |
| Health check says database not connected | Check `DB_*` values in `backend/.env` and that PostgreSQL is running |
| React page says "Cannot reach the API" | Run `php artisan serve` in `backend/` |
| `Your Composer dependencies require a PHP version ">= 8.4.1"` | Update PHP (macOS: `brew upgrade php`) |
| `relation "sessions" does not exist` (or any missing table) | Run `php artisan migrate` |
| `port is already allocated` when starting Docker | PostgreSQL is already running on your laptop: set `DB_PORT=5433` in `backend/.env`, then `docker compose up -d` again |
| `password authentication failed` with Docker | The database was first created with other settings: `docker compose down -v`, then `docker compose up -d` and `php artisan migrate --seed` |
| Error `Failed opening required '/index.php'` | You switched branches while `php artisan serve` was running – stop it (Ctrl+C) and start it again |
| React says "Cannot reach the API" but `/api/health` works | Stop and restart `npm run dev` (it forwards `/api` to Laravel, see `frontend/vite.config.js`) |

## Customer Storefront, Authentication and Middleware (Lab 7 & 8)

The customer-facing storefront is implemented separately from the existing admin pages.
Both roles use Laravel Sanctum personal access tokens. The browser stores the returned token
for the current demo session and sends it as a Bearer token to the API.

### Account roles

- `customer` accounts are created through `POST /api/auth/register`. The API always assigns
  the `customer` role; a client cannot register itself as an administrator.
- `admin` accounts are created locally through `AdminSeeder`. Configure `ADMIN_NAME`,
  `ADMIN_EMAIL` and a private `ADMIN_PASSWORD` in `backend/.env` before running the seeder.
  Do not commit your real `.env` file or administrator password.
- `EnsureUserRole` is registered as the `role` middleware alias in `bootstrap/app.php`.
  Protected admin routes require `auth:sanctum` and `role:admin`; storefront routes require
  `auth:sanctum` and `role:customer`.

After copying `.env.example` to `.env`, make sure `APP_URL` matches your Laravel server address,
set the administrator credentials and run:

```bash
cd backend
php artisan migrate --seed
```

### Customer workflow

| Feature | API | Description |
|---|---|---|
| Register | `POST /api/auth/register` | Creates a customer account and issues a token |
| Login / logout | `POST /api/auth/login`, `POST /api/auth/logout` | Verifies credentials and revokes the current token |
| Current user | `GET /api/auth/me` | Returns the authenticated account |
| Catalogue categories | `GET /api/catalogue/categories` | Lists categories for signed-in customers |
| Catalogue products | `GET /api/catalogue/products` | Lists products; accepts `keyword` and `category_id` filters |
| Product detail | `GET /api/catalogue/products/{id}` | Returns product image URL, description, price, category and stock |
| Cart | `GET /api/cart`, `POST /api/cart/items` | Lists cart contents and adds product quantities |
| Cart update/remove | `PUT /api/cart/items/{id}`, `DELETE /api/cart/items/{id}` | Changes or removes a cart line owned by the current customer |
| Checkout | `POST /api/checkout` | Creates a pending order and demo payment after validating available stock |
| Demo payment | `POST /api/orders/{id}/pay` | Simulates payment success and deducts stock only once |
| Order history | `GET /api/orders` | Lists only the current customer's orders |

The sample catalogue uses the real product photos already stored in `backend/public/images/products/`.
The Product model converts local `/images/...` paths into backend URLs using `APP_URL`; make sure
`APP_URL` in `backend/.env` matches the Laravel server address used by the browser.

The checkout request accepts `shipping_address` and `payment_method: demo_card`. This is a
coursework simulation only: it does not contact a bank or collect real card details. The server
calculates all totals from database prices; totals supplied by the browser are never trusted.
Stock is checked during cart updates, checkout and payment. Payment uses a database transaction,
and repeated payment requests do not deduct inventory a second time.

### Middleware and defensive programming

- `auth:sanctum` rejects requests without a valid token (HTTP 401).
- `role:admin` and `role:customer` reject authenticated accounts with the wrong role (HTTP 403).
- Login and registration are rate-limited with `throttle:5,1`; checkout and payment use `throttle:10,1`.
- Registration, cart updates, checkout and payment validate inputs on the server.
- Cart and order lookups are scoped to the signed-in customer to prevent access to another account's data.
- Customer deletion revokes all of that account's personal access tokens before removing the user.

## Automated Testing (Lab 9)

Run the full Laravel test suite from `backend/`:

```bash
php artisan test
```

Run an individual module or scenario suite:

```bash
php artisan test --filter=CategoryApiTest
php artisan test --filter=ProductApiTest
php artisan test --filter=CustomerApiTest
php artisan test --filter=InventoryApiTest
php artisan test --filter=AuthApiTest
php artisan test --filter=StorefrontSystemTest
php artisan test --filter=ModuleModelTest
```

`CategoryApiTest`, `ProductApiTest`, `CustomerApiTest` and `InventoryApiTest` exercise the
admin-side modules. `ModuleModelTest` contains isolated model checks. `AuthApiTest` covers
login, registration, token revocation and role middleware. `StorefrontSystemTest` contains the
three end-to-end coursework scenarios and two integration checks (category/product/catalogue;
cart/checkout/payment/inventory).

The test environment uses the in-memory SQLite database configured in `phpunit.xml`. Enable the
PHP `pdo_sqlite` extension on the computer running tests. No live PostgreSQL data is modified
by `php artisan test`.
