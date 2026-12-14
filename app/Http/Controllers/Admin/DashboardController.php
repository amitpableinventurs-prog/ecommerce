<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $products = Product::query();
        $enquiries = Enquiry::query();

        if ($user->isVendor()) {
            $products->where('vendor_id', $user->id);
            $enquiries->where('vendor_id', $user->id);
        }

        $stats = [
            'products' => (clone $products)->count(),
            'active_products' => (clone $products)->where('is_active', true)->count(),
            'enquiries' => (clone $enquiries)->count(),
            'new_enquiries' => (clone $enquiries)->where('status', 'new')->count(),
        ];

        if ($user->isAdmin()) {
            $stats['categories'] = Category::count();
            $stats['vendors'] = User::vendors()->count();
        }

        $latestEnquiries = (clone $enquiries)->with(['product', 'vendor'])->latest()->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'latestEnquiries'));
    }
}
