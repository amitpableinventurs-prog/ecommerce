<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontEnquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_pages_render(): void
    {
        $product = Product::factory()->create();

        $this->get('/')->assertOk()->assertSee($product->name);
        $this->get('/shop')->assertOk()->assertSee($product->name);
        $this->get(route('category.show', $product->category))->assertOk()->assertSee($product->name);
        $this->get(route('vendor.show', $product->vendor))->assertOk()->assertSee($product->name);
        $this->get('/vendors')->assertOk()->assertSee($product->vendor->displayName());
        $this->get(route('product.show', $product))->assertOk()->assertSee('Send Enquiry');
    }

    public function test_hidden_products_are_not_shown(): void
    {
        $hidden = Product::factory()->create(['is_active' => false]);
        $vendorOff = Product::factory()->for(User::factory()->inactive(), 'vendor')->create();
        $catOff = Product::factory()->for(Category::factory()->state(['is_active' => false]))->create();

        foreach ([$hidden, $vendorOff, $catOff] as $p) {
            $this->get(route('product.show', $p))->assertNotFound();
            $this->get('/shop')->assertDontSee($p->name);
        }
    }

    public function test_customer_can_send_enquiry_instead_of_buying(): void
    {
        $product = Product::factory()->create();

        $this->post(route('enquiry.store', $product), [
            'name' => 'Ravi Verma',
            'email' => 'ravi@example.com',
            'phone' => '+91 98765 43210',
            'quantity' => 3,
            'message' => 'Best price?',
        ])->assertRedirect(route('product.show', $product))->assertSessionHas('enquiry_sent');

        $this->assertDatabaseHas('enquiries', [
            'product_id' => $product->id,
            'vendor_id' => $product->vendor_id,
            'product_name' => $product->name,
            'name' => 'Ravi Verma',
            'email' => 'ravi@example.com',
            'phone' => '+91 98765 43210',
            'quantity' => 3,
            'status' => 'new',
        ]);
    }

    public function test_enquiry_requires_name_email_and_phone(): void
    {
        $product = Product::factory()->create();

        $this->post(route('enquiry.store', $product), ['phone' => 'abc'])
            ->assertSessionHasErrors(['name', 'email', 'phone'], null, 'enquiry');

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_honeypot_silently_drops_bot_submissions(): void
    {
        $product = Product::factory()->create();

        $this->post(route('enquiry.store', $product), [
            'name' => 'Bot', 'email' => 'bot@example.com', 'phone' => '1234567', 'website' => 'spam.example',
        ])->assertSessionHas('enquiry_sent');

        $this->assertDatabaseCount('enquiries', 0);
    }
}
