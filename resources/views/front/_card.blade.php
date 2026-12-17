<article class="p-card">
    <div class="media{{ $product->hasIllustration() ? ' cover' : '' }}">
        @if ($product->image)<img src="{{ $product->thumbUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
        @else <div class="ph"><x-icon name="package" size="56"/></div>@endif
        <div class="badges">
            @if ($product->hasDiscount())<span class="chip chip-sale">−{{ $product->discountPercent() }}%</span>@endif
            @if ($product->is_featured)<span class="chip" style="background:#fff;color:var(--ink)"><x-icon name="sparkles" size="12"/> Featured</span>@endif
        </div>
        <div class="quick"><span class="btn btn-sm"><x-icon name="message" size="15"/> Send enquiry</span></div>
    </div>
    <div class="body">
        <span class="cat">{{ $product->category?->name }}</span>
        <a href="{{ route('product.show', $product) }}" class="name">{{ $product->name }}</a>
        <span class="by">by {{ $product->vendor?->storefrontName() }} <x-icon name="verified" size="14" class="verified"/></span>
        <div class="foot">
            @if ($product->price !== null)
                <span class="price">{{ money($product->displayPrice()) }}@if ($product->hasDiscount())<del>{{ money($product->price) }}</del>@endif</span>
            @else
                <span class="price-request">Price on request</span>
            @endif
            <span class="enq" aria-hidden="true"><x-icon name="arrow-right" size="18"/></span>
        </div>
    </div>
</article>
