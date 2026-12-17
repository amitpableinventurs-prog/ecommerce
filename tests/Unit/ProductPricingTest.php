<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Support\Thumbnail;
use Tests\TestCase;

class ProductPricingTest extends TestCase
{
    public function test_sale_price_below_price_is_a_discount(): void
    {
        $p = new Product(['price' => 1000, 'sale_price' => 750]);

        $this->assertTrue($p->hasDiscount());
        $this->assertSame(25, $p->discountPercent());
        $this->assertSame('750.00', $p->displayPrice());
    }

    public function test_no_discount_without_lower_sale_price(): void
    {
        foreach ([[1000, null], [1000, 1000], [1000, 1200], [null, 500]] as [$price, $sale]) {
            $p = new Product(['price' => $price, 'sale_price' => $sale]);
            $this->assertFalse($p->hasDiscount());
            $this->assertNull($p->discountPercent());
        }

        $this->assertSame('1000.00', (new Product(['price' => 1000, 'sale_price' => 1200]))->displayPrice());
        $this->assertNull((new Product)->displayPrice());
    }

    public function test_money_formats_with_shop_currency(): void
    {
        config(['shop.currency' => '₹']);

        $this->assertSame('₹1,234.50', money(1234.5));
        $this->assertSame('₹0.00', money(0));
        $this->assertSame('', money(null));
    }

    public function test_illustrations_are_detected_by_extension(): void
    {
        $this->assertTrue((new Product(['image' => 'gifthouse/1.SVG']))->hasIllustration());
        $this->assertFalse((new Product(['image' => 'gifthouse/1.jpg']))->hasIllustration());
        $this->assertFalse((new Product)->hasIllustration());
    }

    public function test_thumbnail_paths(): void
    {
        $this->assertSame('thumbs/gifthouse/12.jpg', Thumbnail::path('gifthouse/12.jpg'));
        $this->assertSame('thumbs/products/abc.jpg', Thumbnail::path('products/abc.png'));
        $this->assertSame('thumbs/products/v1.2/abc.jpg', Thumbnail::path('products/v1.2/abc.webp'));
    }
}
