<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        return $this->listing($request, 'All Products');
    }

    public function category(Request $request, Category $category)
    {
        abort_unless($category->is_active, 404);

        return $this->listing($request, $category->name, category: $category);
    }

    public function vendor(Request $request, User $vendor)
    {
        abort_unless($vendor->isVendor() && $vendor->is_active && ! $vendor->isHiddenOnStorefront(), 404);

        return $this->listing($request, $vendor->displayName(), vendor: $vendor);
    }

    public function vendors()
    {
        $vendors = User::listed()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('company_name')->paginate(24);

        return view('front.vendors', compact('vendors'));
    }

    private function listing(Request $request, string $title, ?Category $category = null, ?User $vendor = null)
    {
        $query = Product::visible()->with(['vendor', 'category']);

        if ($category) {
            $query->whereIn('category_id', $category->descendantIds());
        } elseif ($request->filled('category')) {
            $query->where('category_id', $request->integer('category'));
        }

        if ($vendor) {
            $query->where('vendor_id', $vendor->id);
        } elseif ($request->filled('vendor')) {
            $query->where('vendor_id', $request->integer('vendor'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->q.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('short_description', 'like', $term)
                ->orWhere('sku', 'like', $term)
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $term)
                    ->orWhereHas('parent', fn ($p) => $p->where('name', 'like', $term))));
        }

        // Price / budget filter on the price the customer actually pays.
        $minPrice = is_numeric($request->input('min_price')) ? max(0, (float) $request->input('min_price')) : null;
        $maxPrice = is_numeric($request->input('max_price')) ? max(0, (float) $request->input('max_price')) : null;
        if ($minPrice !== null) {
            $query->whereRaw('COALESCE(sale_price, price) >= CAST(? AS DECIMAL(12,2))', [$minPrice]);
        }
        if ($maxPrice !== null) {
            $query->whereRaw('COALESCE(sale_price, price) <= CAST(? AS DECIMAL(12,2))', [$maxPrice]);
        }

        match ($request->input('sort')) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) IS NULL, COALESCE(sale_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return view('front.shop', [
            'title' => $title,
            'products' => $query->paginate(12)->withQueryString(),
            'currentCategory' => $category,
            'currentVendor' => $vendor,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'budgets' => [
                'Under ₹500' => [null, 500],
                '₹500 – ₹1,000' => [500, 1000],
                '₹1,000 – ₹2,000' => [1000, 2000],
                '₹2,000 – ₹5,000' => [2000, 5000],
                'Above ₹5,000' => [5000, null],
            ],
            'categories' => Category::active()->whereNull('parent_id')->with(['children' => fn ($q) => $q->where('is_active', true)])->orderBy('sort_order')->orderBy('name')->get(),
            'vendors' => User::listed()->orderBy('company_name')->get(),
        ]);
    }
}
