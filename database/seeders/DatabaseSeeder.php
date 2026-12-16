<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Site Admin',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $vendors = collect([
            ['TechWorld Electronics', 'Rahul Sharma', 'vendor@example.com', '+91 98765 43210', 'Nehru Place, New Delhi'],
            ['Urban Threads', 'Priya Mehta', 'urban@example.com', '+91 98200 11223', 'Linking Road, Mumbai'],
            ['HomeNest Furnishings', 'Arjun Nair', 'homenest@example.com', '+91 99000 44556', 'Indiranagar, Bengaluru'],
        ])->map(fn ($v) => User::updateOrCreate(['email' => $v[2]], [
            'company_name' => $v[0], 'name' => $v[1], 'phone' => $v[3], 'address' => $v[4],
            'slug' => Str::slug($v[0]), 'password' => 'password',
            'role' => User::ROLE_VENDOR, 'is_active' => true,
            'logo' => $this->image('vendors/'.Str::slug($v[0]).'.svg'),
        ]));

        $tree = [
            'Electronics' => ['Mobiles', 'Laptops', 'Accessories'],
            'Fashion' => ['Men', 'Women'],
            'Home & Living' => ['Furniture', 'Decor'],
        ];
        $cats = [];
        $order = 0;
        foreach ($tree as $parent => $children) {
            $p = Category::updateOrCreate(['slug' => Str::slug($parent)], [
                'name' => $parent, 'sort_order' => $order++, 'is_active' => true,
                'image' => $this->image('categories/'.Str::slug($parent).'.svg'),
            ]);
            foreach ($children as $child) {
                $cats[$child] = Category::updateOrCreate(['slug' => Str::slug($child)], [
                    'name' => $child, 'parent_id' => $p->id, 'is_active' => true,
                    'image' => $this->image('categories/'.Str::slug($child).'.svg'),
                ]);
            }
        }

        $products = [
            // vendor index, category, name, price, sale, featured
            [0, 'Mobiles', 'Galaxy Pro 5G Smartphone (8GB/128GB)', 24999, 21999, true],
            [0, 'Mobiles', 'Nova Lite 4G Smartphone', 11999, null, false],
            [0, 'Laptops', 'UltraBook 14" i5 Laptop', 58990, 54990, true],
            [0, 'Laptops', 'Creator 16" Workstation', null, null, false],
            [0, 'Accessories', 'Wireless Noise-Cancelling Headphones', 7999, 5999, true],
            [0, 'Accessories', '65W USB-C Fast Charger', 1499, null, false],
            [1, 'Men', 'Classic Cotton Oxford Shirt', 1899, 1499, true],
            [1, 'Men', 'Slim Fit Stretch Denim', 2499, null, false],
            [1, 'Women', 'Handblock Printed Kurta Set', 3299, 2799, true],
            [1, 'Women', 'Linen Summer Dress', 2199, null, false],
            [2, 'Furniture', 'Solid Sheesham Wood Coffee Table', 12499, 10999, true],
            [2, 'Furniture', '3-Seater Fabric Sofa', null, null, false],
            [2, 'Decor', 'Handcrafted Brass Table Lamp', 3499, null, false],
            [2, 'Decor', 'Macramé Wall Hanging', 999, 799, false],
        ];

        foreach ($products as $i => [$v, $cat, $name, $price, $sale, $featured]) {
            $slug = Str::slug($name);
            Product::updateOrCreate(['slug' => $slug], [
                'image' => $this->image("products/{$slug}.svg"),
                'gallery' => array_values(array_filter([
                    $this->image("products/{$slug}-2.svg"),
                    $this->image("products/{$slug}-3.svg"),
                ])),
                'vendor_id' => $vendors[$v]->id,
                'category_id' => $cats[$cat]->id,
                'name' => $name,
                'sku' => 'SKU-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'short_description' => 'Premium quality '.strtolower($cat).' item from '.$vendors[$v]->company_name.'.',
                'description' => "Key features:\n• High quality materials\n• Warranty / easy replacement from the vendor\n• Bulk orders welcome — send an enquiry for the best price.",
                'price' => $price,
                'sale_price' => $sale,
                'stock' => rand(0, 50),
                'is_active' => true,
                'is_featured' => $featured,
            ]);
        }

        $this->call(GiftHouseCatalogSeeder::class);

        if (Enquiry::count() === 0) {
            $p = Product::where('slug', Str::slug('Galaxy Pro 5G Smartphone (8GB/128GB)'))->first();
            Enquiry::create([
                'product_id' => $p->id, 'vendor_id' => $p->vendor_id, 'product_name' => $p->name,
                'name' => 'Amit Kumar', 'email' => 'amit.customer@example.com', 'phone' => '+91 90000 12345',
                'quantity' => 2, 'message' => 'Is there any discount for 2 units? Need delivery in Pune.', 'status' => 'new',
            ]);
            $p = Product::where('slug', Str::slug('Solid Sheesham Wood Coffee Table'))->first();
            Enquiry::create([
                'product_id' => $p->id, 'vendor_id' => $p->vendor_id, 'product_name' => $p->name,
                'name' => 'Sneha Patil', 'email' => 'sneha@example.com', 'phone' => '+91 91234 56789',
                'quantity' => 1, 'message' => 'Do you have this in a darker finish?', 'status' => 'contacted',
            ]);
        }
    }

    /**
     * Copy a bundled demo image (database/seeders/images) to the public disk
     * and return its stored path, or null if the file isn't bundled.
     */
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
