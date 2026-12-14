<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'vendor_id' => fn (array $a) => Product::find($a['product_id'])->vendor_id,
            'product_name' => fn (array $a) => Product::find($a['product_id'])->name,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '+91 98765 43210',
            'quantity' => 1,
            'status' => 'new',
        ];
    }
}
