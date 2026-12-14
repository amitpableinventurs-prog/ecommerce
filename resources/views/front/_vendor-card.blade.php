<a href="{{ route('vendor.show', $vendor) }}" class="v-card">
    <div class="top">
        <div class="logo-img">@if ($vendor->logo)<img src="{{ Storage::url($vendor->logo) }}" alt="">@else @include('partials.placeholder', ['text' => $vendor->displayName()]) @endif</div>
        <div>
            <h3>{{ $vendor->displayName() }} <x-icon name="verified" size="16" class="verified"/></h3>
            <div class="meta">
                <span><x-icon name="package" size="14"/> {{ $vendor->products_count }} {{ Str::plural('product', $vendor->products_count) }}</span>
                @if ($vendor->address)<span><x-icon name="pin" size="14"/> {{ Str::afterLast($vendor->address, ', ') }}</span>@endif
            </div>
        </div>
    </div>
    <div class="visit">Visit store <x-icon name="arrow-right" size="18"/></div>
</a>
