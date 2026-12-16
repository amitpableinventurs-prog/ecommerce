<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeds the "Gift House Group" vendor with its catalog of apparels, corporate gifts
 * and trophies (data: database/seeders/data/gift-house.json).
 *
 * In the JSON, "mrp" is the regular price and "price" the selling price. A product
 * with an MRP gets price = MRP and sale_price = selling price, so the storefront
 * shows the discount. Trophies have only one price.
 *
 * Safe to re-run: records are matched by email and slug.
 *
 *   php artisan db:seed --class=GiftHouseCatalogSeeder
 */
class GiftHouseCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/gift-house.json')), true, flags: JSON_THROW_ON_ERROR);

        $v = $data['vendor'];
        $vendor = User::updateOrCreate(['email' => $v['email']], [
            'company_name' => $v['company_name'],
            'name' => $v['name'],
            'phone' => $v['phone'],
            'address' => $v['address'],
            'slug' => Str::slug($v['company_name']),
            'password' => 'password',
            'role' => User::ROLE_VENDOR,
            'is_active' => true,
            'logo' => $this->image('vendors/'.Str::slug($v['company_name']).'.svg'),
        ]);

        $order = (int) Category::whereNull('parent_id')->max('sort_order') + 1;

        foreach ($data['categories'] as $top) {
            $parent = $this->category($top, null, $order++);

            foreach ($top['children'] as $i => $child) {
                $category = $this->category($child, $parent->id, $i);

                foreach ($child['products'] as $p) {
                    $mrp = $p['mrp'] ?? null;
                    $skuSlug = Str::slug($p['sku']);

                    Product::updateOrCreate(['slug' => Str::slug($p['name'])], [
                        'vendor_id' => $vendor->id,
                        'category_id' => $category->id,
                        'name' => $p['name'],
                        'sku' => $p['sku'],
                        'short_description' => $p['short'] ?? $category->name.' from '.$vendor->company_name.'.',
                        'description' => $this->description($p, $category),
                        'price' => $mrp ?? $p['price'],
                        'sale_price' => $mrp ? $p['price'] : null,
                        'stock' => 100,
                        'image' => $this->image("products/gh-{$skuSlug}.svg"),
                        'gallery' => [],
                        'is_active' => true,
                        'is_featured' => (bool) ($p['featured'] ?? false),
                    ]);
                }
            }
        }
    }

    private function category(array $c, ?int $parentId, int $sortOrder): Category
    {
        $slug = Str::slug($c['name']);

        return Category::updateOrCreate(['slug' => $slug], [
            'name' => $c['name'],
            'parent_id' => $parentId,
            'description' => $c['description'] ?? null,
            'sort_order' => $sortOrder,
            'is_active' => true,
            'image' => $this->image("categories/{$slug}.svg"),
        ]);
    }

    private function description(array $p, Category $category): string
    {
        $lines = ["Code: {$p['sku']}", "Category: {$category->fullName()}"];
        if (! empty($p['short'])) {
            $lines[] = '';
            $lines[] = $p['short'];
        }

        return implode("\n", array_merge($lines, [
            '',
            'Why order from us:',
            '• Custom logo printing / branding available',
            '• Bulk and corporate orders welcome — send an enquiry for the best price',
            '• Printing & GST charges extra as applicable',
        ]));
    }

    /** Copy a bundled demo image to the public disk; returns the stored path or null. */
    private function image(string $relative): ?string
    {
        $source = database_path('seeders/images/'.$relative);
        if (! is_file($source)) {
            return null;
        }

        $target = 'demo/'.$relative;
        Storage::disk('public')->put($target, file_get_contents($source));

        return $target;
    }
}
