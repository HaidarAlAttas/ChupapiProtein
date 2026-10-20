CSEB5223 Software Construction & Methods Semester 1 2026/2027 Lab 

Group Name: ChupapiProtein

Description:

Online Local Mart System selling protein for athlete and bodybuilders

Group Members:

1.  Syed Muhammad Haidar bin Syed Ali Alattas (BSW01086687)
2.  Ahmad Afif Din Bin Sazimi (BSW01086639)
3.  Muhammad Thayyib bin Mohd Khairi (BSW01086551)
4.  Rayyan Bin Abdul Rahman (SW0107401)

---

## Running the project locally

1. Install XAMPP (Apache + MySQL/MariaDB + PHP 8).
2. Put this folder inside `htdocs` and start Apache and MySQL.
3. In phpMyAdmin, import `sql/protein_shop.sql`.
   If your database was created from an older version of that file, import `sql/add_categories.sql` once instead.
4. Open `http://localhost/<folder-name>/login.html` and log in as the admin (`admin` / `password`).
   Change this password after setup.

## Modules (Lab 3 & 4 – Construction of Inputs and Outputs)

### Category module – Syed Muhammad Haidar (UC-10 Manage Product Categories)

Admin page: `admin/categories.html` (linked from the admin navbar).

| Function | Where |
|---|---|
| Create | "+ Add Category" form → `php/admin_add_category.php` |
| Search | Keyword in name, description or ID → `php/search_categories.php` (shows "No category found…" when empty) |
| Edit | Edit button → `php/admin_edit_category.php`, then a Before / After table shows the changes |
| Delete | Delete button → confirm dialog with all attributes → `php/admin_delete_category.php` (blocked while the category still has products) |
| Data display | Table of all categories with product counts → `php/get_categories.php` |

Code structure:

- `php/Category.php` – Category class: typed attributes, getters and setters with validation
- `php/CategoryRepository.php` – all database queries for categories (prepared statements)
- `php/json_response.php`, `php/admin_guard.php` – shared helpers any module can reuse
- `js/admin-categories.js` – page logic, grouped by create / search / edit / delete / display
- `sql/add_categories.sql` – `categories` table, `products.category_id` and the six store categories
