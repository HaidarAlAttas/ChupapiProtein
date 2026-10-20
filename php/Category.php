<?php
/**
 * Category – entity class for a product category (UC-10 Manage Product Categories).
 *
 * Holds the attributes of one category with their data types and validates
 * every value in its setters, so an invalid category can never be created.
 *
 * Author : Syed Muhammad Haidar
 * Module : Category (Lab 3 & 4 – Construction of Inputs and Outputs)
 */
class Category
{
    public const NAME_MAX_LENGTH        = 100;
    public const DESCRIPTION_MAX_LENGTH = 500;

    private ?int $id = null;             // null until the category is saved
    private string $name = '';
    private ?string $description = null;
    private ?string $createdAt = null;   // set by the database (timestamp)
    private int $productCount = 0;       // number of products using this category

    public function __construct(string $name = '', ?string $description = null)
    {
        if ($name !== '') {
            $this->setName($name);
        }
        $this->setDescription($description);
    }

    /** Build a Category from a database row (associative array). */
    public static function fromRow(array $row): Category
    {
        $category = new Category($row['name'], $row['description'] ?? null);
        $category->setId((int) $row['id']);
        $category->setCreatedAt($row['created_at'] ?? null);
        $category->setProductCount((int) ($row['product_count'] ?? 0));
        return $category;
    }

    // ---------------------------------------------------------------- getters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getProductCount(): int
    {
        return $this->productCount;
    }

    // ---------------------------------------------------------------- setters

    public function setId(int $id): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Category ID must be a positive number.');
        }
        $this->id = $id;
    }

    /** Name is required, trimmed and at most 100 characters. */
    public function setName(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Category name is required.');
        }
        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new InvalidArgumentException('Category name must be ' . self::NAME_MAX_LENGTH . ' characters or fewer.');
        }
        $this->name = $name;
    }

    /** Description is optional; an empty string is stored as null. */
    public function setDescription(?string $description): void
    {
        $description = $description === null ? null : trim($description);
        if ($description === '') {
            $description = null;
        }
        if ($description !== null && mb_strlen($description) > self::DESCRIPTION_MAX_LENGTH) {
            throw new InvalidArgumentException('Description must be ' . self::DESCRIPTION_MAX_LENGTH . ' characters or fewer.');
        }
        $this->description = $description;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function setProductCount(int $productCount): void
    {
        $this->productCount = max(0, $productCount);
    }

    // ---------------------------------------------------------------- output

    /** Convert to an array for JSON responses. */
    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'description'   => $this->description,
            'created_at'    => $this->createdAt,
            'product_count' => $this->productCount,
        ];
    }
}
