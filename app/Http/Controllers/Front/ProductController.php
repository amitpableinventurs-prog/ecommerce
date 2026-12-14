<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Product;

class ProductController extends Controller
{
    public function show(Product $product)
    {
        abort_unless(Product::visible()->whereKey($product->id)->exists(), 404);

        $product->load(['vendor', 'category.parent']);

        $related = Product::visible()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['vendor', 'category'])
            ->inRandomOrder()->limit(4)->get();

        return view('front.product', compact('product', 'related'));
    }
}
