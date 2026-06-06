<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubCategoryController extends Controller
{
    private function scopedSubCategory(Category $category, SubCategory $subcategory): SubCategory
    {
        return $category->subCategories()->whereKey($subcategory->getKey())->firstOrFail();
    }

    public function create(Category $category)
    {
        return view('subcategories.create', compact('category'));
    }

    public function index(Request $request, Category $category)
    {
        $query = $category->subCategories()->orderBy('name');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $subCategories = $query->get();

        return view('subcategories.index', compact('category', 'subCategories', 'search'));
    }

    public function store(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                // Check uniqueness of name under same category
                Rule::unique('sub_categories')->where(fn ($query) => $query->where('category_id', $category->id)),
            ],
            'description' => 'nullable|string',
        ]);

        $category->subCategories()->create($validated);

        return redirect()->route('categories.subcategories.index', $category)
            ->with('success', 'Subcategory created successfully.');
    }

    public function edit(Category $category, SubCategory $subcategory)
    {
        $subCategory = $this->scopedSubCategory($category, $subcategory);
        return view('subcategories.edit', compact('category', 'subCategory'));
    }

    public function update(Request $request, Category $category, SubCategory $subcategory)
    {
        $subCategory = $this->scopedSubCategory($category, $subcategory);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sub_categories')
                    ->where(fn ($query) => $query->where('category_id', $category->id))
                    ->ignore($subCategory->id),
            ],
            'description' => 'nullable|string',
        ]);

        $subCategory->update($validated);

        return redirect()->route('categories.subcategories.index', $category)
            ->with('success', 'Subcategory updated successfully.');
    }

    public function destroy(Category $category, SubCategory $subcategory)
    {
        $subCategory = $this->scopedSubCategory($category, $subcategory);
        if ($subCategory->products()->exists()) {
            return back()->with('error', 'Cannot delete subcategory with associated products.');
        }

        $subCategory->delete();

        return redirect()->route('categories.subcategories.index', $category)
            ->with('success', 'Subcategory deleted successfully.');
    }
}
