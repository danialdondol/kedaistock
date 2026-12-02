<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // List categories with how many items each one holds
    public function index()
    {
        $categories = Category::withCount('items')->orderBy('name')->get();

        return view('categories.index', ['categories' => $categories]);
    }

    // Show the add-category form
    public function create()
    {
        return view('categories.create', ['category' => new Category()]);
    }

    // Save a new category
    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return redirect()->route('categories.index')->with('success', 'Category added.');
    }

    // Show the edit form
    public function edit(Category $category)
    {
        return view('categories.edit', ['category' => $category]);
    }

    // Save changes to a category
    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    // Delete a category; its items stay and become uncategorised
    public function destroy(Category $category)
    {
        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Category deleted. Its items are now uncategorised.');
    }

    // Shared validation for add and edit
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'.($category ? ','.$category->id : '')],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
