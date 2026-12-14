<a href="{{ route('product.show', $product) }}" class="product-card" style="text-decoration:none">
    <div class="img">
        @if ($product->image)<img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
        @else @include('partials.placeholder', ['text' => $product->name]) @endif
        @if ($product->hasDiscount())<span class="tag badge badge-inactive">Sale</span>@endif
    </div>
    <div class="body">
        <span class="muted small">{{ $product->category?->name }}</span>
        <span class="name">{{ $product->name }}</span>
        <span class="vendor">by {{ $product->vendor?->displayName() }}</span>
        <div class="foot">
            <span class="price">@if ($product->price !== null){{ money($product->displayPrice()) }}@if ($product->hasDiscount())<del>{{ money($product->price) }}</del>@endif @else <span class="muted small">Price on request</span>@endif</span>
            <span class="btn btn-sm">Enquire</span>
        </div>
    </div>
</a>
