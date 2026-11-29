<?php

/**
 * CategoryController – create, search, display, edit and delete product categories
 * (UC-10 Manage Product Categories).
 *
 * Every response is JSON in the same shape: { "message": "...", "data": ... }
 *
 * Author: Syed Muhammad Haidar
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /** Data display: return every category, sorted by name. */
    public function index(): JsonResponse
    {
        $categories = Category::orderBy('name')->get();

        return response()->json([
            'message' => $categories->count() . ' categories found.',
            'data'    => $categories,
        ]);
    }

    /** Search: find categories by keyword; 404 with a "not found" message when nothing matches. */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['keyword' => ['required', 'string', 'max:100']]);
        $keyword = trim((string) $request->query('keyword', ''));

        if ($keyword === '') {
            return response()->json(['message' => 'Please enter a keyword to search.', 'data' => []], 422);
        }

        $results = Category::matching($keyword)->orderBy('name')->get();

        if ($results->isEmpty()) {
            return response()->json([
                'message' => "No category found matching \"{$keyword}\".",
                'data'    => [],
            ], 404);
        }

        return response()->json([
            'message' => $results->count() . " result(s) found for \"{$keyword}\".",
            'data'    => $results,
        ]);
    }

    /** Create: validate the input (CategoryRequest), then save the new category. */
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = new Category();
        $category->setName($request->validated('name'));
        $category->setDescription($request->validated('description'));
        $category->save();

        return response()->json([
            'message' => "Category \"{$category->getName()}\" added.",
            'data'    => $category,
        ], 201);
    }

    /** Show one category (used before editing or deleting). */
    public function show(int $category): JsonResponse
    {
        return response()->json(['message' => 'Category found.', 'data' => $this->findCategory($category)]);
    }

    /** Edit: save the changes and return the data before and after, so the page can show them. */
    public function update(CategoryRequest $request, int $category): JsonResponse
    {
        $category = $this->findCategory($category);
        $before = $category->toArray(); // copy of the data before the change

        $category->setName($request->validated('name'));
        $category->setDescription($request->validated('description'));
        $category->save();

        return response()->json([
            'message' => "Category \"{$category->getName()}\" updated.",
            'data'    => ['before' => $before, 'after' => $category->fresh()],
        ]);
    }

    /** Delete: remove the category and return what was deleted. */
    public function destroy(int $category): JsonResponse
    {
        $category = $this->findCategory($category);
        $deleted = $category->toArray(); // keep a copy to show what was deleted
        $category->delete();

        return response()->json([
            'message' => "Category \"{$deleted['name']}\" deleted.",
            'data'    => $deleted,
        ]);
    }

    /** Find a category by ID, or stop with a 404 "not found" message. */
    private function findCategory(int $id): Category
    {
        $category = Category::find($id);

        if ($category === null) {
            throw new HttpResponseException(response()->json([
                'message' => "Category with ID {$id} not found.",
                'data'    => null,
            ], 404));
        }

        return $category;
    }
}
