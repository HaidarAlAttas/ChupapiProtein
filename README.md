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
| Backend (REST API) | Laravel 13 (PHP 8.3+) | `backend/` |
| Frontend | React + Vite | `frontend/` |
| Database | PostgreSQL | – |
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

- **PHP 8.3 or newer** and **Composer** – check with `php -v` and `composer -V`
  (macOS: `brew install php composer`; Windows: install from php.net and getcomposer.org)
- **Node.js** (LTS) – check with `node -v`
- **PostgreSQL** (with pgAdmin if you want a GUI) – make sure the PHP `pdo_pgsql` extension is enabled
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

### 3. Create the database

In pgAdmin (or `psql`), create an empty database named **`chupapi_protein`**.

### 4. Run the backend (Laravel API)

```bash
cd backend
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Open `backend/.env` and set `DB_USERNAME` / `DB_PASSWORD` to your own PostgreSQL login, then:

```bash
php artisan migrate
php artisan serve             # http://127.0.0.1:8000
```

Check it works: open <http://127.0.0.1:8000/api/health> – you should see `"connected": true`.

### 5. Run the frontend (React), in a second terminal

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
| React says "Cannot reach the API" but `/api/health` works | Stop and restart `npm run dev` (it forwards `/api` to Laravel, see `frontend/vite.config.js`) |
