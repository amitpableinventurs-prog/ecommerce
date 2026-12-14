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
        abort_unless($vendor->isVendor() && $vendor->is_active, 404);

        return $this->listing($request, $vendor->displayName(), vendor: $vendor);
    }

    public function vendors()
    {
        $vendors = User::vendors()->active()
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
                ->orWhere('sku', 'like', $term));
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
            'categories' => Category::active()->whereNull('parent_id')->with(['children' => fn ($q) => $q->where('is_active', true)])->orderBy('sort_order')->orderBy('name')->get(),
            'vendors' => User::vendors()->active()->orderBy('company_name')->get(),
        ]);
    }
}
