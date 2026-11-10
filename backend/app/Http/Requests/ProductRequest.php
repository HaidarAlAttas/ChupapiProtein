<?php

/**
 * ProductRequest – validation rules for creating and editing a product.
 * Laravel runs these rules before the controller method; invalid input
 * returns HTTP 422 with a message for each field.
 *
 * Author: Afif
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    /** Anyone may call this for now (admin login is added in Lab 7/8). */
    public function authorize(): bool
    {
        return true;
    }

    /** Trim and prepare input fields before validation. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'        => trim((string) $this->input('name', '')),
            'brand'       => trim((string) $this->input('brand', '')),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'image_url'   => $this->filled('image_url') ? trim((string) $this->input('image_url')) : null,
        ]);
    }

    /** Validation rules matching the team task list specification. */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name'        => ['required', 'string', 'max:150'],
            'brand'       => ['required', 'string', 'max:100'],
            'price'       => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'image_url'   => ['nullable', 'url'],
        ];
    }

    /** Friendlier error messages shown on the page. */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Please select a product category.',
            'category_id.exists'   => 'The selected category is invalid.',
            'name.required'        => 'Product name is required.',
            'name.max'             => 'Product name must be 150 characters or fewer.',
            'brand.required'       => 'Brand name is required.',
            'brand.max'            => 'Brand name must be 100 characters or fewer.',
            'price.required'       => 'Price is required.',
            'price.numeric'        => 'Price must be a valid number.',
            'price.min'            => 'Price cannot be negative.',
            'image_url.url'        => 'The image URL must be a valid web link.',
        ];
    }
}