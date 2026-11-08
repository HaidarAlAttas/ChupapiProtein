<?php

/**
 * Category model – a group of products such as "Protein Powders" or "Pre-Workout"
 * (UC-10 Manage Product Categories).
 *
 * Attributes (see class diagram):
 *   id : int, name : string, description : string|null,
 *   created_at : datetime, updated_at : datetime
 *
 * Author: Syed Muhammad Haidar
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
<<<<<<< HEAD
use Illuminate\Database\Eloquent\Relations\HasMany;
=======
>>>>>>> origin/main

class Category extends Model
{
    /** Columns that may be filled from a request. */
    protected $fillable = ['name', 'description'];

    /** Data types used when reading the attributes. */
    protected $casts = [
        'id'         => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ------------------------------------------------------------ getters
<<<<<<< HEAD
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
=======

>>>>>>> origin/main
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

    // ------------------------------------------------------------ setters

    /** Store the name without extra spaces at the start or end. */
    public function setName(string $name): void
    {
        $this->name = trim($name);
    }

    /** Store the description, saving an empty value as null. */
    public function setDescription(?string $description): void
    {
        $description = $description === null ? null : trim($description);
        $this->description = $description === '' ? null : $description;
    }

    // ------------------------------------------------------------ search

    /**
     * Search criteria: the keyword matches part of the name or description
     * (not case-sensitive), or the exact ID when the keyword is a number.
     */
    public function scopeMatching($query, string $keyword)
    {
        $like = '%' . mb_strtolower($keyword) . '%';

        return $query->where(function ($inner) use ($keyword, $like) {
            $inner->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(description) LIKE ?', [$like]);

            if (ctype_digit($keyword)) {
                $inner->orWhere('id', (int) $keyword);
            }
        });
    }
}
