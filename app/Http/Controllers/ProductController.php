<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'subCategory', 'brand'])
            ->withSum(['stockTransactions as stock_in' => fn ($q) => $q->where('type', '=', 'in')], 'quantity')
            ->withSum(['stockTransactions as stock_out' => fn ($q) => $q->where('type', '=', 'out')], 'quantity')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($p) => tap($p, fn ($x) => $x->current_stock = (int) ($x->stock_in ?? 0) - (int) ($x->stock_out ?? 0)));

        return view('products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::with(['subCategories', 'brands'])->orderBy('name')->get();
        $barcodeType = Setting::get('barcode_type', 'CODE128');

        return view('products.create', compact('categories', 'barcodeType'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'sub_category_id' => [
                'nullable',
                'exists:sub_categories,id',
                Rule::exists('sub_categories', 'id')->where(function ($q) use ($request) {
                    $categoryId = $request->input('category_id');

                    return $categoryId ? $q->where('category_id', $categoryId) : $q;
                }),
            ],
            'brand_id' => [
                'nullable',
                'exists:brands,id',
                Rule::exists('brands', 'id')->where(fn ($q) => $q->where('category_id', $request->input('category_id'))),
            ],
            'description' => 'nullable|string',
            'barcode' => 'nullable|string|max:100|unique:products,barcode',
            'reorder_level' => 'nullable|integer|min:0',
        ]);

        Product::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'sub_category_id' => $validated['sub_category_id'] ?? null,
            'brand_id' => $validated['brand_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'barcode' => $validated['barcode'] ?? null,
            'reorder_level' => $validated['reorder_level'] ?? null,
        ]);

        return redirect()->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        return redirect()->route('products.index');
    }

    public function edit(Product $product)
    {
        $product->loadMissing(['category', 'subCategory', 'brand']);
        $categories = Category::with(['subCategories', 'brands'])->orderBy('name')->get();
        $barcodeType = Setting::get('barcode_type', 'CODE128');

        return view('products.edit', compact('product', 'categories', 'barcodeType'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'sub_category_id' => [
                'nullable',
                'exists:sub_categories,id',
                Rule::exists('sub_categories', 'id')->where(function ($q) use ($request) {
                    $categoryId = $request->input('category_id');

                    return $categoryId ? $q->where('category_id', $categoryId) : $q;
                }),
            ],
            'brand_id' => [
                'nullable',
                'exists:brands,id',
                Rule::exists('brands', 'id')->where(fn ($q) => $q->where('category_id', $request->input('category_id'))),
            ],
            'description' => 'nullable|string',
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->ignore($product->id),
            ],
            'reorder_level' => 'nullable|integer|min:0',
        ]);

        $product->update([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'sub_category_id' => $validated['sub_category_id'] ?? null,
            'brand_id' => $validated['brand_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'barcode' => $validated['barcode'] ?? null,
            'reorder_level' => $validated['reorder_level'] ?? null,
        ]);

        return redirect()->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }
}
