# ChupapiProtein – Lab 7, 8 and 9 Implementation & Evidence Guide

This guide accompanies the customer-side storefront and Laravel API additions. The customer-facing
features reuse the current React + Laravel + PostgreSQL architecture and the existing Category,
Product, Customer and Inventory modules.

## 1. Lab 7 & 8 – Defensive programming

| Control | Implementation | Expected behaviour | Evidence to capture |
|---|---|---|---|
| Registration input | `AuthController::register()` | Missing name, invalid/duplicate email, weak password or mismatched confirmation is rejected with HTTP 422 | Register form with invalid input and Laravel validation response |
| Product filters | `ProductController::search()` | Non-string keyword, excessive keyword length or invalid category ID is rejected | Request validation code and invalid category filter response |
| Cart quantity | `CartController::store()` and `update()` | Quantity must be an integer from 1–100 and cannot exceed available inventory | Cart form before/after add and an over-stock error response |
| Checkout | `CheckoutController::store()` | Shipping address is required; server recalculates order total and checks inventory inside a transaction | Checkout page and empty/insufficient-stock validation response |
| Payment | `PaymentController::pay()` | Stock is deducted only after every order line passes stock validation; repeated payment does not deduct twice | Successful payment result and repeated-payment result with unchanged stock |
| Customer ownership | `CartController`, `OrderController`, `PaymentController` | A customer can only read or change their own cart and orders | Two customer accounts; second account receives HTTP 404 for another user's cart item/order |

## 2. Lab 7 & 8 – Middleware

| Middleware | Applied to | Expected result |
|---|---|---|
| `auth:sanctum` | Admin CRUD, customer catalogue, cart, checkout and orders | Missing/invalid token receives HTTP 401 |
| `role:admin` | Category, Product, Customer and Inventory administration APIs | Authenticated customer receives HTTP 403; administrator is allowed |
| `role:customer` | Catalogue, Cart, Checkout, Payment and Order APIs | Authenticated administrator receives HTTP 403; customer is allowed |
| `throttle:5,1` | Register and login | Requests above five attempts in one minute are temporarily rejected with HTTP 429 |
| `throttle:10,1` | Checkout and payment | Repeated checkout/payment requests are rate-limited |

Middleware implementation files:

- `backend/app/Http/Middleware/EnsureUserRole.php`
- `backend/bootstrap/app.php` (the `role` middleware alias)
- `backend/routes/api.php` (the protected admin and customer route groups)
- `backend/app/Http/Controllers/Api/AuthController.php` (register, login, logout, current user)

## 3. Customer-side workflow

| Page | Frontend file | API used |
|---|---|---|
| Sign in / registration | `frontend/src/auth/auth-pages.jsx` | `/api/auth/login`, `/api/auth/register` |
| Catalogue and category search | `frontend/src/pages/catalogue-page.jsx` | `/api/catalogue/categories`, `/api/catalogue/products` |
| Product details | `frontend/src/pages/product-detail-page.jsx` | `/api/catalogue/products/{id}` |
| Shopping cart | `frontend/src/pages/cart-page.jsx` | `/api/cart`, `/api/cart/items` |
| Checkout and demo payment | `frontend/src/pages/checkout-page.jsx` | `/api/checkout`, `/api/orders/{id}/pay` |
| Order history | `frontend/src/pages/orders-page.jsx` | `/api/orders` |

Product images are served from `backend/public/images/products/`; local image paths are resolved
using `APP_URL` in `backend/.env`. Product detail output includes the working image URL, description
and price.

Payment is simulated for coursework demonstration. The implementation does not connect to a bank,
collect real card details or process real payments. The backend recalculates totals from database
prices and records a demo transaction reference.

## 4. Lab 9 – Module testing

Run each command from `backend/` after installing Composer dependencies and configuring the local
`.env` file, with PHP `pdo_sqlite` enabled for the in-memory test database.

| Module | Test class | Main cases |
|---|---|---|
| Category | `CategoryApiTest` | Create, reject empty/duplicate name, search, edit, delete and missing ID |
| Product | `ProductApiTest` | Create, show details, search/filter, reject invalid category/price/image, update and delete |
| Customer | `CustomerApiTest` | Admin create/search/delete, invalid/duplicate data, password hidden, token revoked on deletion |
| Inventory | `InventoryApiTest` | Create, validation, duplicate stock record, search, edit, restock, delete, options and model methods |
| Authentication / middleware | `AuthApiTest` | Registration, login, invalid credentials, logout, token verification, role access and rate limit |
| Model unit checks | `ModuleModelTest` | Category/Product/User/Inventory/CartItem/Order/OrderItem/Payment model behaviour |

Commands:

```bash
php artisan test --filter=CategoryApiTest
php artisan test --filter=ProductApiTest
php artisan test --filter=CustomerApiTest
php artisan test --filter=InventoryApiTest
php artisan test --filter=AuthApiTest
php artisan test --filter=ModuleModelTest
```

For each module, capture the terminal output showing the test class, number of tests and pass/fail
summary. Do not fill in a passing result unless the command actually passes on the team's machine.

## 5. Lab 9 – Integration testing (minimum two)

| ID | Modules | Test procedure | Expected result |
|---|---|---|---|
| INT-01 | Category → Product → Customer Catalogue | Create a category and product; authenticate as customer; open category list; filter products by category; open details | Product appears under its correct category and the detail response includes image URL, description, price and inventory |
| INT-02 | Cart → Inventory → Checkout/Order → Payment | Add a product to cart; check server-calculated total; checkout; confirm demo payment | Pending order/payment are created; successful payment changes payment status and order status; stock decreases by purchased quantity exactly once |

Run both integration tests with:

```bash
php artisan test --filter=StorefrontSystemTest
```

## 6. Lab 9 – System testing (three required scenarios)

### SYS-01 – Customer browses catalogue

1. Sign in using a customer account.
2. Open the catalogue page.
3. Select a product category and search/filter.
4. Open the product detail page.
5. Verify that product image, description and pricing are displayed.

Expected result: the customer sees only the available catalogue data, the chosen category filter returns matching products, and the detail page displays the product information.

### SYS-02 – Customer purchases a product

1. Sign in as a customer.
2. Select a product.
3. Add it to the shopping cart.
4. Change quantity and verify the calculated total.
5. Proceed to checkout and submit a shipping address.
6. Confirm the simulated demo payment.
7. Verify successful payment and updated stock.

Expected result: the backend calculates the total, creates an order and pending payment, records successful payment, clears the cart and deducts stock once. This is a demo payment only.

### SYS-03 – Administrator creates and deletes a customer

1. Sign in as administrator.
2. Create a new customer account in Manage Customer Accounts.
3. Sign out from the administrator account.
4. Sign in using the newly created customer credentials.
5. Verify customer authentication and customer-only access.
6. Sign out from the customer account.
7. Sign in as administrator again.
8. Delete the newly created customer account.
9. Attempt to sign in again using the deleted account.

Expected result: the new account can authenticate while it exists. After deletion, the account record and active access tokens are removed, and a subsequent login attempt receives HTTP 401.

Run the three system tests with:

```bash
php artisan test --filter=StorefrontSystemTest
```

## 7. Local setup and administrator account

If this is an existing local database, run migrations without dropping existing data:

```bash
cd backend
composer install
php artisan migrate
```

Set these values in `backend/.env` using a private password (do not commit `.env`):

```dotenv
ADMIN_NAME="ChupapiProtein Administrator"
ADMIN_EMAIL=admin@chupapiprotein.local
ADMIN_PASSWORD=replace-with-a-private-password
```

Then create/update the local administrator account:

```bash
php artisan db:seed --class=AdminSeeder
```

The Category, Product, Inventory and Customer seeders use repeatable records, so `php artisan db:seed`
can be rerun to refresh the sample data. The administrator seeder only creates an admin when the
`ADMIN_EMAIL` and `ADMIN_PASSWORD` values are configured.

Start both applications:

```bash
# Terminal 1
cd backend
php artisan serve

# Terminal 2
cd frontend
npm install
npm run dev
```

## 8. Screenshot checklist for the report

- Middleware source: `EnsureUserRole.php`, middleware alias in `bootstrap/app.php`, route groups in `routes/api.php`.
- Defensive validation: invalid registration, invalid category filter, cart quantity above stock, checkout without address, insufficient stock and repeated payment.
- Module tests: one terminal result screenshot per module test class listed in Section 4.
- Integration tests: INT-01 category/product/catalogue and INT-02 cart/checkout/payment/inventory.
- SYS-01: customer login, filtered catalogue, product detail showing image/description/price.
- SYS-02: add to cart, calculated total, checkout, payment success and stock update.
- SYS-03: admin creates account, customer signs in, admin deletes account, deleted account login fails.

The working copy supplied for implementation did not contain `backend/vendor/`, and Composer is not
installed in the editing environment. PHP and JavaScript/JSX syntax checks were performed, but the
Laravel PHPUnit results still need to be captured by running the commands above on a configured
team machine.

---

## Follow-up after the first local PHPUnit run (29 Nov 2026)

The first complete run supplied by the team reported **44 tests, 39 passed, 4 failed, 1 error, 199 assertions, 322 ms**.

The reported failures were:

1. `AuthApiTest::test_logout_revokes_the_current_token` — expected HTTP 401 after logout, received HTTP 200.
2. `CustomerApiTest::test_deleting_customer_revokes_existing_personal_access_tokens` — expected HTTP 401 after customer deletion, received HTTP 200.
3. `StorefrontSystemTest::test_system_scenario_3_admin_creates_deletes_customer_and_deleted_account_cannot_login` — expected HTTP 401 after deletion, received HTTP 200.
4. `StorefrontSystemTest::test_customers_cannot_view_or_modify_another_customers_cart_lines` — expected the second customer's `item_count` to be 0, received 1.

The single error was `ExampleTest::test_the_application_returns_a_successful_response`: Laravel reported that no application encryption key had been specified.

A test-only correction has been applied in this follow-up package:

- Clear Laravel's cached auth guards between simulated API requests when a test switches bearer-token identities.
- In the customer token-revocation test, clear the `actingAs(admin)` test authentication and use an explicit administrator bearer token for deletion.
- Add a test-only `APP_KEY` entry to `phpunit.xml`; keep the real application key in the private `.env` file.

These corrections are **not yet verified** because a second full PHPUnit run has not been supplied. Run:

```bash
php artisan test
php artisan test --filter=AuthApiTest
php artisan test --filter=CustomerApiTest
php artisan test --filter=StorefrontSystemTest
```

Record the new output. Do not report the correction as successful until the affected tests pass on a fresh run.
