<a href="{{ route('vendor.show', $vendor) }}" class="vendor-card">
    @if ($vendor->logo)<img src="{{ Storage::url($vendor->logo) }}" alt="">@else @include('partials.placeholder', ['text' => $vendor->displayName()]) @endif
    <div><strong>{{ $vendor->displayName() }}</strong>
        <div class="muted small">{{ $vendor->products_count }} {{ Str::plural('product', $vendor->products_count) }}</div></div>
</a>
