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
        $categories = Category::active()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->limit(8)->get()
            ->each(fn (Category $c) => $c->setAttribute(
                'visible_products_count',
                Product::visible()->whereIn('category_id', $c->descendantIds())->count()
            ));

        $vendorCount = User::vendors()->active()->count();

        return view('front.home', [
            'categories' => $categories,
            'featured' => Product::visible()->where('is_featured', true)->with(['vendor', 'category'])->latest()->limit(8)->get(),
            'latest' => Product::visible()->with(['vendor', 'category'])->latest()->limit(8)->get(),
            'vendors' => User::vendors()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->limit(6)->get(),
            'heroProducts' => Product::visible()->whereNotNull('image')->where('is_featured', true)->latest()->limit(3)->get(),
            'stats' => [
                'products' => Product::visible()->count(),
                'vendors' => $vendorCount,
                'categories' => Category::active()->count(),
            ],
        ]);
    }
}
