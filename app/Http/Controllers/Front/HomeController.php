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
        return view('front.home', [
            'categories' => Category::active()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->limit(8)->get(),
            'featured' => Product::visible()->where('is_featured', true)->with(['vendor', 'category'])->latest()->limit(8)->get(),
            'latest' => Product::visible()->with(['vendor', 'category'])->latest()->limit(8)->get(),
            'vendors' => User::vendors()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->limit(6)->get(),
        ]);
    }
}
