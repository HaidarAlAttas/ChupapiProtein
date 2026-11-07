<?php

/**
 * InventoryController – create, search, display, edit, delete and restock
 * product stock levels (UC-11 Manage Inventory Levels).
 *
 * Every response is JSON in the same shape: { "message": "...", "data": ... }
 * Each record includes its product (name, brand) and "is_low_stock".
 *
 * Author: Rayyan Bin Abdul Rahman
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryRequest;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    /** Data display: return every stock record with its product, sorted by product name. */
    public function index(): JsonResponse
    {
        $inventories = $this->sortedByProductName(Inventory::with('product')->get());

        return response()->json([
            'message' => $inventories->count() . ' stock record(s) found.',
            'data'    => $inventories,
        ]);
    }

    /**
     * Search: product name/brand keyword and/or the "low stock only" filter;
     * 404 with a "not found" message when nothing matches.
     */
    public function search(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('keyword', ''));
        $lowStockOnly = $request->boolean('low_stock_only');

        if ($keyword === '' && !$lowStockOnly) {
            return response()->json([
                'message' => 'Please enter a product name or tick "Low stock only" to search.',
                'data'    => [],
            ], 422);
        }

        $query = Inventory::with('product');
        if ($keyword !== '') {
            $query->matching($keyword);
        }
        if ($lowStockOnly) {
            $query->lowStock();
        }
        $results = $this->sortedByProductName($query->get());

        $criteria = $this->describeCriteria($keyword, $lowStockOnly);

        if ($results->isEmpty()) {
            return response()->json([
                'message' => "No stock record found for {$criteria}.",
                'data'    => [],
            ], 404);
        }

        return response()->json([
            'message' => $results->count() . " result(s) found for {$criteria}.",
            'data'    => $results,
        ]);
    }

    /** Create: validate the input (InventoryRequest), then save the new stock record. */
    public function store(InventoryRequest $request): JsonResponse
    {
        $inventory = new Inventory();
        $inventory->setProductId((int) $request->validated('product_id'));
        $inventory->setQuantity((int) $request->validated('quantity'));
        $inventory->setLowStockThreshold((int) $request->validated('low_stock_threshold'));
        $inventory->save();
        $inventory->load('product');

        return response()->json([
            'message' => "Stock record for \"{$inventory->product->name}\" added with quantity {$inventory->getQuantity()}.",
            'data'    => $inventory,
        ], 201);
    }

    /** Show one stock record (used before editing or deleting). */
    public function show(int $inventory): JsonResponse
    {
        return response()->json(['message' => 'Stock record found.', 'data' => $this->findInventory($inventory)]);
    }

    /** Edit: save the changes and return the data before and after, so the page can show them. */
    public function update(InventoryRequest $request, int $inventory): JsonResponse
    {
        $inventory = $this->findInventory($inventory);
        $before = $inventory->toArray(); // copy of the data before the change

        $inventory->setProductId((int) $request->validated('product_id'));
        $inventory->setQuantity((int) $request->validated('quantity'));
        $inventory->setLowStockThreshold((int) $request->validated('low_stock_threshold'));
        $inventory->save();

        $after = $inventory->fresh('product');

        return response()->json([
            'message' => "Stock record for \"{$after->product->name}\" updated.",
            'data'    => ['before' => $before, 'after' => $after],
        ]);
    }

    /** Delete: remove the stock record and return what was deleted. */
    public function destroy(int $inventory): JsonResponse
    {
        $inventory = $this->findInventory($inventory);
        $deleted = $inventory->toArray(); // keep a copy to show what was deleted
        $inventory->delete();

        return response()->json([
            'message' => "Stock record for \"{$deleted['product']['name']}\" deleted.",
            'data'    => $deleted,
        ]);
    }

    /** Restock: add the delivered amount using the model's restock() method. */
    public function restock(Request $request, int $inventory): JsonResponse
    {
        $inventory = $this->findInventory($inventory);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:' . InventoryRequest::MAX_QUANTITY],
        ], [
            'amount.required' => 'Please enter how many units arrived.',
            'amount.integer'  => 'Restock amount must be a whole number.',
            'amount.min'      => 'Restock amount must be at least 1.',
            'amount.max'      => 'Restock amount cannot be more than ' . InventoryRequest::MAX_QUANTITY . '.',
        ]);

        $amount = (int) $data['amount'];
        if ($inventory->getQuantity() + $amount > InventoryRequest::MAX_QUANTITY) {
            return response()->json([
                'message' => 'Stock cannot go above ' . InventoryRequest::MAX_QUANTITY . ' units.',
                'errors'  => ['amount' => ['Stock cannot go above ' . InventoryRequest::MAX_QUANTITY . ' units.']],
            ], 422);
        }

        $before = $inventory->getQuantity();
        $inventory->restock($amount);

        return response()->json([
            'message' => "Restocked \"{$inventory->product->name}\": {$before} + {$amount} = {$inventory->getQuantity()} units.",
            'data'    => $inventory->fresh('product'),
        ]);
    }

    /**
     * Product drop-down: every product (id, name, brand) and whether it already has a stock record.
     * Kept in this module so the Inventory page works on its own.
     */
    public function productOptions(): JsonResponse
    {
        $productIdsWithStock = Inventory::pluck('product_id')->all();

        $options = Product::orderBy('name')->get(['id', 'name', 'brand'])
            ->map(fn (Product $product) => [
                'id'        => $product->id,
                'name'      => $product->name,
                'brand'     => $product->brand,
                'has_stock' => in_array($product->id, $productIdsWithStock, true),
            ]);

        return response()->json([
            'message' => $options->count() . ' product(s) available.',
            'data'    => $options,
        ]);
    }

    /** Find a stock record (with its product) by ID, or stop with a 404 "not found" message. */
    private function findInventory(int $id): Inventory
    {
        $inventory = Inventory::with('product')->find($id);

        if ($inventory === null) {
            throw new HttpResponseException(response()->json([
                'message' => "Stock record with ID {$id} not found.",
                'data'    => null,
            ], 404));
        }

        return $inventory;
    }

    /** Sort stock records by product name (A to Z) and reset the list keys. */
    private function sortedByProductName($inventories)
    {
        return $inventories->sortBy(fn (Inventory $item) => mb_strtolower($item->product->name ?? ''))->values();
    }

    /** Words describing the search, used in the result and "not found" messages. */
    private function describeCriteria(string $keyword, bool $lowStockOnly): string
    {
        if ($keyword !== '' && $lowStockOnly) {
            return "\"{$keyword}\" (low stock only)";
        }

        return $keyword !== '' ? "\"{$keyword}\"" : 'low stock items';
    }
}
