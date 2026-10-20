<?php
/**
 * CategoryRepository – all database operations for categories
 * (create, read, search, update, delete).
 *
 * Keeps SQL out of the endpoint scripts (single responsibility) and uses
 * prepared statements everywhere to prevent SQL injection.
 *
 * Author : Syed Muhammad Haidar
 * Module : Category (Lab 3 & 4)
 */
require_once __DIR__ . '/Category.php';

class CategoryRepository
{
    /** Shared SELECT that also counts how many products use each category. */
    private const SELECT_WITH_COUNT =
        'SELECT c.id, c.name, c.description, c.created_at, COUNT(p.id) AS product_count
           FROM categories c
           LEFT JOIN products p ON p.category_id = c.id';

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Data display: return every category, sorted by name.
     * @return Category[]
     */
    public function findAll(): array
    {
        $sql = self::SELECT_WITH_COUNT . ' GROUP BY c.id ORDER BY c.name ASC';
        $result = $this->conn->query($sql);
        return $this->toCategories($result);
    }

    /** Find one category by its ID, or null when it does not exist. */
    public function findById(int $id): ?Category
    {
        $stmt = $this->conn->prepare(self::SELECT_WITH_COUNT . ' WHERE c.id = ? GROUP BY c.id');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $categories = $this->toCategories($stmt->get_result());
        return $categories[0] ?? null;
    }

    /**
     * Search criteria: the keyword is matched against the category name and
     * description (partial, case-insensitive). A numeric keyword also matches the ID.
     * @return Category[]
     */
    public function search(string $keyword): array
    {
        $like = '%' . $keyword . '%';
        $id   = ctype_digit($keyword) ? (int) $keyword : 0;

        $stmt = $this->conn->prepare(
            self::SELECT_WITH_COUNT .
            ' WHERE c.name LIKE ? OR c.description LIKE ? OR c.id = ?
              GROUP BY c.id ORDER BY c.name ASC'
        );
        $stmt->bind_param('ssi', $like, $like, $id);
        $stmt->execute();
        return $this->toCategories($stmt->get_result());
    }

    /** True when another category already uses this name (case-insensitive). */
    public function nameExists(string $name, ?int $ignoreId = null): bool
    {
        $ignore = $ignoreId ?? 0;
        $stmt = $this->conn->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ?');
        $stmt->bind_param('si', $name, $ignore);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    /** Insert a new category and return it as stored in the database. */
    public function create(Category $category): Category
    {
        $name        = $category->getName();
        $description = $category->getDescription();

        $stmt = $this->conn->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->bind_param('ss', $name, $description);
        $stmt->execute();

        return $this->findById($this->conn->insert_id);
    }

    /** Save the changed name/description and return the updated record. */
    public function update(Category $category): Category
    {
        $id          = $category->getId();
        $name        = $category->getName();
        $description = $category->getDescription();

        $stmt = $this->conn->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
        $stmt->bind_param('ssi', $name, $description, $id);
        $stmt->execute();

        return $this->findById($id);
    }

    /** Delete a category by ID. Returns true when a row was removed. */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    /** Convert a mysqli result into an array of Category objects. */
    private function toCategories(mysqli_result $result): array
    {
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = Category::fromRow($row);
        }
        return $categories;
    }
}
