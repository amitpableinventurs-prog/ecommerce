<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Product;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function about()
    {
        return view('front.about', [
            'stats' => [
                'products' => Product::visible()->count(),
                'categories' => Category::active()->count(),
            ],
            'categories' => Category::active()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->limit(8)->get(),
        ]);
    }

    public function contact()
    {
        return view('front.contact');
    }

    public function send(Request $request)
    {
        // Honeypot: bots fill every field, people never see this one.
        if ($request->filled('website')) {
            return redirect()->route('contact')->with('contact_sent', true);
        }

        $data = $request->validateWithBag('contact', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'min:7', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
        ]);

        ContactMessage::create($data + ['ip_address' => $request->ip()]);

        return redirect()->route('contact')->with('contact_sent', true);
    }
}
