<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\ImageUpload;
use App\Support\Slug;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $products = Product::with(['category', 'vendor'])
            ->withCount('enquiries')
            ->when($user->isVendor(), fn ($q) => $q->where('vendor_id', $user->id))
            ->when($user->isAdmin() && $request->filled('vendor'), fn ($q) => $q->where('vendor_id', $request->vendor))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->q.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'vendors' => $user->isAdmin() ? User::vendors()->orderBy('name')->get() : collect(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.products.form', $this->formData($request, new Product(['is_active' => true, 'stock' => 0])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Slug::unique(Product::class, ($data['slug'] ?? null) ?: $data['name']);
        $data['image'] = ImageUpload::replace($request->file('image'), null, 'products');
        $data['gallery'] = $this->storeGallery($request, []);

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);

        return view('admin.products.form', $this->formData($request, $product));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);

        $data = $this->validated($request, $product);
        $data['slug'] = Slug::unique(Product::class, ($data['slug'] ?? null) ?: $data['name'], $product->id);
        $data['image'] = ImageUpload::replace($request->file('image'), $product->image, 'products');

        $gallery = $product->gallery ?? [];
        $remove = (array) $request->input('remove_gallery', []);
        foreach ($remove as $path) {
            if (in_array($path, $gallery, true)) {
                ImageUpload::delete($path);
            }
        }
        $gallery = array_values(array_diff($gallery, $remove));
        $data['gallery'] = $this->storeGallery($request, $gallery);

        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);

        ImageUpload::delete($product->image);
        foreach ($product->gallery ?? [] as $path) {
            ImageUpload::delete($path);
        }
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    private function authorizeProduct(Request $request, Product $product): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $product->vendor_id === $user->id, 403);
    }

    private function formData(Request $request, Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::with('parent')->orderBy('name')->get(),
            'vendors' => $request->user()->isAdmin() ? User::vendors()->orderBy('name')->get() : collect(),
        ];
    }

    private function storeGallery(Request $request, array $gallery): array
    {
        foreach ((array) $request->file('gallery', []) as $file) {
            $gallery[] = $file->store('products/gallery', 'public');
        }

        return $gallery;
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $user = $request->user();

        $data = $request->validate([
            'vendor_id' => [Rule::requiredIf($user->isAdmin()), 'nullable', 'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_VENDOR)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
            'gallery' => ['nullable', 'array', 'max:8'],
            'gallery.*' => ['image', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string'],
        ]);

        // Vendors can only ever own their own products.
        if ($user->isVendor()) {
            $data['vendor_id'] = $user->id;
        }

        $data['stock'] = $data['stock'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $user->isAdmin()
            ? $request->boolean('is_featured')
            : (bool) $product?->is_featured; // featuring is an admin decision

        unset($data['gallery'], $data['remove_gallery']);

        return $data;
    }
}
