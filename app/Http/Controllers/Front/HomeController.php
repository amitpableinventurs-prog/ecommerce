<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;

class HomeController extends Controller
{
    public function index()
    {
        // One grouped count instead of a count query per category.
        $perCategory = Product::visible()->toBase()->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')->pluck('total', 'category_id');

        $categories = Category::active()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->limit(8)->get()
            ->each(fn (Category $c) => $c->setAttribute(
                'visible_products_count',
                collect($c->descendantIds())->sum(fn ($id) => (int) ($perCategory[$id] ?? 0))
            ));

        $vendorCount = User::listed()->count();

        return view('front.home', [
            'categories' => $categories,
            'featured' => Product::visible()->where('is_featured', true)->with(['vendor', 'category'])->latest()->limit(8)->get(),
            'latest' => Product::visible()->with(['vendor', 'category'])->latest()->limit(8)->get(),
            'vendors' => User::listed()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->limit(6)->get(),
            'heroProducts' => Product::visible()->whereNotNull('image')->where('is_featured', true)->latest()->limit(3)->get(),
            'stats' => [
                'products' => Product::visible()->count(),
                'vendors' => $vendorCount,
                'categories' => Category::active()->count(),
            ],
        ]);
    }
}
