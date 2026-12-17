<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_name_sku_and_category_names(): void
    {
        $parent = Category::factory()->create(['name' => 'Drinkware']);
        $child = Category::factory()->create(['name' => 'Flasks', 'parent_id' => $parent->id]);
        $bottle = Product::factory()->for($child)->create(['name' => 'Steel Bottle', 'sku' => 'GH-111']);
        $pen = Product::factory()->create(['name' => 'Metal Pen', 'sku' => 'PEN-9']);

        $this->get('/shop?q=bottle')->assertSee('Steel Bottle')->assertDontSee('Metal Pen');
        $this->get('/shop?q=PEN-9')->assertSee('Metal Pen')->assertDontSee('Steel Bottle');
        $this->get('/shop?q=flasks')->assertSee('Steel Bottle')->assertDontSee('Metal Pen');
        $this->get('/shop?q=drinkware')->assertSee('Steel Bottle')->assertDontSee('Metal Pen');
        $this->get('/shop?q=nothing-like-this')->assertOk()->assertDontSee('Steel Bottle');
    }

    public function test_budget_filter_and_sorting_use_the_price_customers_pay(): void
    {
        Product::factory()->create(['name' => 'Cheap Item', 'price' => 300]);
        Product::factory()->create(['name' => 'Sale Item', 'price' => 3000, 'sale_price' => 800]);
        Product::factory()->create(['name' => 'Dear Item', 'price' => 4000]);
        Product::factory()->create(['name' => 'Quote Item', 'price' => null]);

        $this->get('/shop?min_price=500&max_price=1000')
            ->assertSee('Sale Item')->assertDontSee('Cheap Item')->assertDontSee('Dear Item')->assertDontSee('Quote Item');
        $this->get('/shop?max_price=500')->assertSee('Cheap Item')->assertDontSee('Sale Item');
        $this->get('/shop?min_price=abc&max_price=')->assertOk()->assertSee('Quote Item')->assertSee('Dear Item');
        $this->get('/shop?min_price=-5')->assertOk()->assertSee('Cheap Item');

        $this->get('/shop?sort=price_asc')->assertSeeInOrder(['Cheap Item', 'Sale Item', 'Dear Item', 'Quote Item']);
        $this->get('/shop?sort=price_desc')->assertSeeInOrder(['Dear Item', 'Sale Item', 'Cheap Item']);
        $this->get('/shop?sort=name')->assertSeeInOrder(['Cheap Item', 'Dear Item', 'Quote Item', 'Sale Item']);
    }

    public function test_category_page_includes_all_subcategory_levels(): void
    {
        $top = Category::factory()->create();
        $mid = Category::factory()->create(['parent_id' => $top->id]);
        $leaf = Category::factory()->create(['parent_id' => $mid->id]);
        $deep = Product::factory()->for($leaf)->create(['name' => 'Deep Product']);
        $other = Product::factory()->create(['name' => 'Other Product']);

        $this->get(route('category.show', $top))->assertOk()->assertSee('Deep Product')->assertDontSee('Other Product');
        $this->get(route('category.show', $mid))->assertSee('Deep Product');
        $this->get(route('category.show', $other->category))->assertDontSee('Deep Product');

        $this->assertEqualsCanonicalizing([$top->id, $mid->id, $leaf->id], $top->descendantIds());

        $top->update(['is_active' => false]);
        $this->get(route('category.show', $top))->assertNotFound();
    }

    public function test_home_page_counts_products_in_subcategories_with_few_queries(): void
    {
        foreach (range(1, 8) as $i) {
            $top = Category::factory()->create(['sort_order' => $i]);
            foreach (range(1, 2) as $j) {
                Product::factory()->count(2)->for(Category::factory()->create(['parent_id' => $top->id]))->create();
            }
        }
        $first = Category::whereNull('parent_id')->orderBy('sort_order')->first();

        DB::enableQueryLog();
        $this->get('/')->assertOk()->assertSee($first->name)->assertSee('4 products');
        $this->assertLessThan(25, count(DB::getQueryLog()), 'Home page should not run a query per category');
    }

    public function test_hidden_vendor_is_never_named_on_the_storefront(): void
    {
        $vendor = User::factory()->create(['company_name' => 'Secret Supplier Ltd', 'email' => 'hidden@example.com']);
        config(['shop.hidden_vendors' => ['hidden@example.com'], 'shop.name' => 'MarketHub']);
        $product = Product::factory()->for($vendor, 'vendor')->create(['name' => 'Branded Mug']);

        foreach (['/', '/shop', '/vendors', route('category.show', $product->category), route('product.show', $product), '/shop?vendor='.$vendor->id] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Secret Supplier');
        }
        $this->get('/shop')->assertSee('Branded Mug')->assertSee('by MarketHub', false);
        $this->get(route('vendor.show', $vendor))->assertNotFound();

        // The enquiry thank-you message uses the shop name too, while the panel still records the vendor.
        $this->post(route('enquiry.store', $product), ['name' => 'A', 'email' => 'a@example.com', 'phone' => '9876543210'])
            ->assertRedirect();
        $this->followingRedirects()->get(route('product.show', $product))->assertDontSee('Secret Supplier');
        $this->assertSame($vendor->id, Enquiry::firstOrFail()->vendor_id);
    }

    public function test_inactive_vendor_products_are_hidden(): void
    {
        $vendor = User::factory()->inactive()->create();
        $product = Product::factory()->for($vendor, 'vendor')->create(['name' => 'Ghost Product']);

        $this->get('/shop')->assertDontSee('Ghost Product');
        $this->get(route('product.show', $product))->assertNotFound();
        $this->get(route('vendor.show', $vendor))->assertNotFound();
        $this->post(route('enquiry.store', $product), ['name' => 'A', 'email' => 'a@example.com', 'phone' => '9876543210'])
            ->assertNotFound();
    }

    public function test_malformed_filter_parameters_do_not_cause_errors(): void
    {
        $product = Product::factory()->create();
        $query = 'q[]=x&sort[]=x&status[]=x&vendor[]=1&category[]=1&min_price[]=1&max_price[]=1&page[]=2';

        foreach (['/shop', route('category.show', $product->category), route('vendor.show', $product->vendor)] as $url) {
            $this->get($url.'?'.$query)->assertOk()->assertSee($product->name);
        }

        $admin = User::factory()->admin()->create();
        foreach (['products', 'categories', 'vendors', 'enquiries', 'messages'] as $section) {
            $this->actingAs($admin)->get("/admin/{$section}?{$query}")->assertOk();
        }
        $this->actingAs($admin)->get('/admin/enquiries/export?'.$query)->assertOk();
    }

    public function test_out_of_range_pages_render(): void
    {
        Product::factory()->create();

        $this->get('/shop?page=999')->assertOk();
        $this->get('/shop?page=-1')->assertOk();
        $this->get('/vendors?page=abc')->assertOk();
    }
}
