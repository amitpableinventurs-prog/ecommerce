<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ImageUpload;
use App\Support\Slug;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $vendors = User::vendors()
            ->withCount(['products', 'enquiries'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->q.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('company_name', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->latest()->paginate(20)->withQueryString();

        return view('admin.vendors.index', compact('vendors'));
    }

    public function create()
    {
        return view('admin.vendors.form', ['vendor' => new User(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['role'] = User::ROLE_VENDOR;
        $data['slug'] = Slug::unique(User::class, ($data['company_name'] ?? null) ?: $data['name']);
        $data['logo'] = ImageUpload::replace($request->file('logo'), null, 'vendors');

        User::create($data);

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor created. They can log in at /admin with the email and password you set.');
    }

    public function edit(User $vendor)
    {
        abort_unless($vendor->isVendor(), 404);

        return view('admin.vendors.form', compact('vendor'));
    }

    public function update(Request $request, User $vendor)
    {
        abort_unless($vendor->isVendor(), 404);

        $data = $this->validated($request, $vendor);
        $data['slug'] = Slug::unique(User::class, ($data['company_name'] ?? null) ?: $data['name'], $vendor->id);
        $data['logo'] = ImageUpload::replace($request->file('logo'), $vendor->logo, 'vendors');
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $vendor->update($data);

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor updated.');
    }

    public function destroy(User $vendor)
    {
        abort_unless($vendor->isVendor(), 404);

        foreach ($vendor->products as $product) {
            ImageUpload::delete($product->image);
            foreach ($product->gallery ?? [] as $path) {
                ImageUpload::delete($path);
            }
        }
        ImageUpload::delete($vendor->logo);
        $vendor->delete(); // products cascade; enquiries keep their snapshot

        return back()->with('success', 'Vendor and their products deleted.');
    }

    private function validated(Request $request, ?User $vendor = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($vendor?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'password' => [$vendor ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
