<?php

/**
 * CategoryRequest – validation rules for creating and editing a category.
 * Laravel runs these rules before the controller method; invalid input
 * returns HTTP 422 with a message for each field.
 *
 * Author: Syed Muhammad Haidar
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /** Anyone may call this for now (admin login is added in Lab 7/8). */
    public function authorize(): bool
    {
        return true;
    }

    /** Trim the input before it is validated. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'        => trim((string) $this->input('name', '')),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
        ]);
    }

    /** Validation rules. On edit, the category's own name is ignored by the unique rule. */
    public function rules(): array
    {
        $categoryId = $this->route('category'); // the {category} ID in the URL when editing

        return [
            'name'        => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($categoryId)],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** Friendlier error messages shown on the page. */
    public function messages(): array
    {
        return [
            'name.required' => 'Category name is required.',
            'name.max'      => 'Category name must be 100 characters or fewer.',
            'name.unique'   => 'A category with this name already exists.',
            'description.max' => 'Description must be 500 characters or fewer.',
        ];
    }
}
