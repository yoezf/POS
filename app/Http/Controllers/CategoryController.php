<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Menu categories, edited inline on one page; sort decides the order of the POS tabs. */
class CategoryController extends Controller
{
    public function index()
    {
        return view('catalog.categories', ['categories' => Category::withCount('products')->orderBy('sort')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request, null));
        return back()->with('ok', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));
        return back()->with('ok', 'Kategori disimpan.');
    }

    private function validated(Request $request, ?Category $category): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->ignore($category)],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['sort'] = (int) ($data['sort'] ?? 0);
        return $data;
    }
}
