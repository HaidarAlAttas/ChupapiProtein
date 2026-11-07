<?php

/**
 * InventoryRequest – validation rules for creating and editing a stock record.
 * Laravel runs these rules before the controller method; invalid input
 * returns HTTP 422 with a message for each field.
 *
 * Author: Rayyan Bin Abdul Rahman
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryRequest extends FormRequest
{
    /** Largest stock number accepted, to stop typing mistakes like 99999999. */
    public const MAX_QUANTITY = 100000;

    /** Anyone may call this for now (admin login is added in Lab 7/8). */
    public function authorize(): bool
    {
        return true;
    }

    /** Validation rules. On edit, the record's own product is ignored by the unique rule. */
    public function rules(): array
    {
        $inventoryId = $this->route('inventory'); // the {inventory} ID in the URL when editing

        return [
            'product_id'          => ['required', 'integer', 'exists:products,id',
                                      Rule::unique('inventories', 'product_id')->ignore($inventoryId)],
            'quantity'            => ['required', 'integer', 'min:0', 'max:' . self::MAX_QUANTITY],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:' . self::MAX_QUANTITY],
        ];
    }

    /** Friendlier error messages shown on the page. */
    public function messages(): array
    {
        return [
            'product_id.required'          => 'Please choose a product.',
            'product_id.exists'            => 'The selected product does not exist.',
            'product_id.unique'            => 'This product already has a stock record. Edit or restock it instead.',
            'quantity.required'            => 'Quantity is required.',
            'quantity.integer'             => 'Quantity must be a whole number.',
            'quantity.min'                 => 'Quantity cannot be negative.',
            'quantity.max'                 => 'Quantity cannot be more than ' . self::MAX_QUANTITY . '.',
            'low_stock_threshold.required' => 'Low stock threshold is required.',
            'low_stock_threshold.integer'  => 'Low stock threshold must be a whole number.',
            'low_stock_threshold.min'      => 'Low stock threshold cannot be negative.',
            'low_stock_threshold.max'      => 'Low stock threshold cannot be more than ' . self::MAX_QUANTITY . '.',
        ];
    }
}
