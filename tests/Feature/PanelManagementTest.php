<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use App\Support\Thumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PanelManagementTest extends TestCase
{
    use RefreshDatabase;

    private function productForm(Product $product, array $extra = []): array
    {
        return [
            'vendor_id' => $product->vendor_id, 'category_id' => $product->category_id,
            'name' => $product->name, 'price' => 500, 'is_active' => 1,
        ] + $extra;
    }

    public function test_uploads_get_thumbnails_and_replaced_files_are_removed(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->productForm($product, [
            'image' => UploadedFile::fake()->image('one.jpg', 1600, 1200),
            'gallery' => [UploadedFile::fake()->image('g1.png', 900, 900), UploadedFile::fake()->image('g2.jpg', 300, 200)],
        ]))->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $first = $product->image;
        $disk->assertExists([$first, Thumbnail::path($first), ...$product->gallery]);
        foreach ($product->gallery as $path) {
            $disk->assertExists(Thumbnail::path($path));
        }
        [$w, $h] = getimagesizefromstring($disk->get(Thumbnail::path($first)));
        $this->assertSame([Thumbnail::MAX, 360], [$w, $h]);

        // Cards use the thumbnail, the product page the full image.
        $this->get('/shop')->assertSee($disk->url(Thumbnail::path($first)), false);
        $this->get(route('product.show', $product))->assertSee($disk->url($first), false);

        // Replace the main image and remove one gallery photo.
        [$keep, $drop] = $product->gallery;
        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->productForm($product, [
            'image' => UploadedFile::fake()->image('two.jpg'),
            'remove_gallery' => [$drop, 'products/not-in-this-gallery.jpg'],
        ]))->assertRedirect();

        $product->refresh();
        $disk->assertMissing([$first, Thumbnail::path($first), $drop, Thumbnail::path($drop)]);
        $disk->assertExists([$product->image, $keep]);
        $this->assertSame([$keep], $product->gallery);

        // Deleting the product removes its files.
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect();
        $disk->assertMissing([$product->image, Thumbnail::path($product->image), $keep, Thumbnail::path($keep)]);
        $this->assertModelMissing($product);
    }

    public function test_remove_gallery_cannot_delete_files_of_other_products(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('products/other.jpg', 'x');
        $other = Product::factory()->create(['image' => 'products/other.jpg']);
        $vendor = User::factory()->create();
        $mine = Product::factory()->for($vendor, 'vendor')->create();

        $this->actingAs($vendor)->put(route('admin.products.update', $mine), $this->productForm($mine, [
            'remove_gallery' => [$other->image, '../../.env'],
        ]))->assertRedirect();

        $disk->assertExists('products/other.jpg');
    }

    public function test_thumbnail_command_backfills_existing_images(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('gifthouse/1.jpg', UploadedFile::fake()->image('1.jpg', 900, 600)->getContent());
        $disk->put('gifthouse/2.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        $photo = Product::factory()->create(['image' => 'gifthouse/1.jpg']);
        $drawing = Product::factory()->create(['image' => 'gifthouse/2.svg']);

        $this->artisan('images:thumbnails')->assertSuccessful();

        $disk->assertExists('thumbs/gifthouse/1.jpg');
        $disk->assertMissing('thumbs/gifthouse/2.jpg');
        $this->assertSame($disk->url('thumbs/gifthouse/1.jpg'), $photo->thumbUrl());
        $this->assertSame($disk->url('gifthouse/2.svg'), $drawing->thumbUrl());
    }

    public function test_deleting_a_vendor_removes_products_but_keeps_enquiries(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $vendor = $product->vendor;
        $enquiry = Enquiry::factory()->for($product)->create();

        $this->actingAs($admin)->delete(route('admin.vendors.destroy', $vendor))->assertRedirect();

        $this->assertModelMissing($vendor);
        $this->assertModelMissing($product);
        $enquiry->refresh();
        $this->assertNull($enquiry->vendor_id);
        $this->assertSame($product->name, $enquiry->product_name);
        $this->actingAs($admin)->get(route('admin.enquiries.show', $enquiry))->assertOk();
        $this->actingAs($admin)->get(route('admin.enquiries.index'))->assertOk();
    }

    public function test_admin_cannot_delete_or_edit_an_admin_as_vendor(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.vendors.edit', $admin))->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.vendors.destroy', $admin))->assertNotFound();
        $this->assertModelExists($admin);
    }

    public function test_category_cannot_become_its_own_descendant(): void
    {
        $admin = User::factory()->admin()->create();
        $top = Category::factory()->create(['name' => 'Top']);
        $child = Category::factory()->create(['name' => 'Child', 'parent_id' => $top->id]);
        Category::factory()->create(['name' => 'Grandchild', 'parent_id' => $child->id]);

        $this->actingAs($admin)->get(route('admin.categories.edit', $top))->assertOk()->assertDontSee('Top › Child');
        $this->actingAs($admin)->get(route('admin.categories.create'))->assertSee('Top › Child › Grandchild');

        $this->actingAs($admin)->put(route('admin.categories.update', $top), ['name' => 'Top', 'parent_id' => $child->id, 'is_active' => 1])
            ->assertSessionHasErrors('parent_id');
        $this->actingAs($admin)->put(route('admin.categories.update', $top), ['name' => 'Top', 'parent_id' => $top->id, 'is_active' => 1])
            ->assertSessionHasErrors('parent_id');
        $this->assertNull($top->fresh()->parent_id);
    }

    public function test_profile_password_change_needs_current_password(): void
    {
        $vendor = User::factory()->create();
        $form = ['name' => 'New Name', 'email' => $vendor->email, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'];

        $this->actingAs($vendor)->put(route('admin.profile.update'), $form + ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($vendor)->put(route('admin.profile.update'), $form + ['current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertSame('New Name', $vendor->fresh()->name);
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->post('/admin/login', ['email' => $vendor->email, 'password' => 'newpass123'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_enquiry_export_is_scoped_filtered_and_safe_for_spreadsheets(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        Enquiry::factory()->for($product)->create(['name' => '=HYPERLINK("http://evil")', 'status' => 'new']);
        Enquiry::factory()->for($product)->create(['name' => 'Closed Customer', 'status' => 'closed']);
        Enquiry::factory()->create(['name' => 'Other Vendor Customer']);

        $csv = $this->actingAs($admin)->get(route('admin.enquiries.export'))->assertDownload()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringContainsString('Other Vendor Customer', $csv);

        $csv = $this->actingAs($admin)->get(route('admin.enquiries.export', ['status' => 'closed']))->streamedContent();
        $this->assertStringContainsString('Closed Customer', $csv);
        $this->assertStringNotContainsString('HYPERLINK', $csv);

        $csv = $this->actingAs($product->vendor)->get(route('admin.enquiries.export'))->streamedContent();
        $this->assertStringContainsString('Closed Customer', $csv);
        $this->assertStringNotContainsString('Other Vendor Customer', $csv);
    }

    public function test_enquiry_status_must_be_known(): void
    {
        $admin = User::factory()->admin()->create();
        $enquiry = Enquiry::factory()->create();

        $this->actingAs($admin)->put(route('admin.enquiries.update', $enquiry), ['status' => 'hacked'])->assertSessionHasErrors('status');
        $this->assertSame('new', $enquiry->fresh()->status);
    }

    public function test_dashboard_counts_are_scoped_to_the_vendor(): void
    {
        $vendor = User::factory()->create();
        $mine = Product::factory()->for($vendor, 'vendor')->create(['name' => 'My Top Product']);
        Enquiry::factory()->count(2)->for($mine)->create();
        Enquiry::factory()->count(3)->create();

        $this->actingAs($vendor)->get(route('admin.dashboard'))->assertOk()->assertSee('My Top Product');
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
    }
}
