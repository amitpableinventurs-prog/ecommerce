<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Product;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    public function store(Request $request, Product $product)
    {
        abort_unless(Product::visible()->whereKey($product->id)->exists(), 404);

        // Simple honeypot: bots fill every field, people never see this one.
        if ($request->filled('website')) {
            return back()->with('enquiry_sent', true);
        }

        $data = $request->validateWithBag('enquiry', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:7', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
        ]);

        Enquiry::create($data + [
            'product_id' => $product->id,
            'vendor_id' => $product->vendor_id,
            'product_name' => $product->name,
            'quantity' => $data['quantity'] ?? 1,
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('product.show', $product)->with('enquiry_sent', true);
    }
}
