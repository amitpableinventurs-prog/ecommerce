<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk();
    }

    public function test_login_and_inactive_accounts(): void
    {
        $vendor = User::factory()->create(['email' => 'v@example.com']);
        $this->post('/admin/login', ['email' => 'v@example.com', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($vendor);

        auth()->logout();
        User::factory()->inactive()->create(['email' => 'off@example.com']);
        $this->post('/admin/login', ['email' => 'off@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_open_every_panel_page(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $enquiry = Enquiry::factory()->for($product)->create();

        foreach ([
            route('admin.dashboard'), route('admin.products.index'), route('admin.products.create'),
            route('admin.products.edit', $product), route('admin.categories.index'), route('admin.categories.create'),
            route('admin.categories.edit', $product->category), route('admin.vendors.index'), route('admin.vendors.create'),
            route('admin.vendors.edit', $product->vendor), route('admin.enquiries.index'),
            route('admin.enquiries.show', $enquiry), route('admin.profile.edit'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)->get(route('admin.enquiries.export'))->assertOk()
            ->assertDownload();
    }

    public function test_admin_creates_category_vendor_and_product_with_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Kitchen Tools', 'is_active' => 1])
            ->assertRedirect(route('admin.categories.index'));
        $category = Category::where('slug', 'kitchen-tools')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.vendors.store'), [
            'name' => 'Seller One', 'company_name' => 'Seller Co', 'email' => 'seller@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'is_active' => 1,
        ])->assertRedirect(route('admin.vendors.index'));
        $vendor = User::where('email', 'seller@example.com')->firstOrFail();
        $this->assertTrue($vendor->isVendor());
        $this->assertSame('seller-co', $vendor->slug);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'vendor_id' => $vendor->id, 'category_id' => $category->id, 'name' => 'Chef Knife',
            'price' => 999, 'is_active' => 1, 'is_featured' => 1,
            'image' => UploadedFile::fake()->image('knife.jpg'),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'chef-knife')->firstOrFail();
        $this->assertSame($vendor->id, $product->vendor_id);
        $this->assertTrue($product->is_featured);
        Storage::disk('public')->assertExists($product->image);

        $this->get('/')->assertSee('Chef Knife');
    }

    public function test_vendor_is_scoped_to_own_products_and_enquiries(): void
    {
        $vendor = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create();
        $mine = Product::factory()->for($vendor, 'vendor')->for($category)->create();
        $theirs = Product::factory()->for($other, 'vendor')->for($category)->create();
        $myEnquiry = Enquiry::factory()->for($mine)->create(['name' => 'Mine Customer']);
        $theirEnquiry = Enquiry::factory()->for($theirs)->create(['name' => 'Their Customer']);

        $this->actingAs($vendor);

        $this->get(route('admin.products.index'))->assertSee($mine->name)->assertDontSee($theirs->name);
        $this->get(route('admin.products.edit', $theirs))->assertForbidden();
        $this->delete(route('admin.products.destroy', $theirs))->assertForbidden();

        $this->get(route('admin.enquiries.index'))->assertSee('Mine Customer')->assertDontSee('Their Customer');
        $this->get(route('admin.enquiries.show', $theirEnquiry))->assertForbidden();
        $this->get(route('admin.enquiries.show', $myEnquiry))->assertOk();

        // Admin-only areas
        $this->get(route('admin.categories.index'))->assertForbidden();
        $this->get(route('admin.vendors.index'))->assertForbidden();

        // A vendor can't assign a product to someone else or feature it
        $this->post(route('admin.products.store'), [
            'vendor_id' => $other->id, 'category_id' => $category->id, 'name' => 'Sneaky', 'is_active' => 1, 'is_featured' => 1,
        ])->assertRedirect();
        $sneaky = Product::where('name', 'Sneaky')->firstOrFail();
        $this->assertSame($vendor->id, $sneaky->vendor_id);
        $this->assertFalse($sneaky->is_featured);
    }

    public function test_enquiry_status_can_be_updated(): void
    {
        $admin = User::factory()->admin()->create();
        $enquiry = Enquiry::factory()->create();

        $this->actingAs($admin)->put(route('admin.enquiries.update', $enquiry), ['status' => 'contacted', 'admin_note' => 'Called'])
            ->assertRedirect();

        $this->assertSame('contacted', $enquiry->fresh()->status);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $product->category))->assertSessionHas('error');
        $this->assertModelExists($product->category);
    }
}
