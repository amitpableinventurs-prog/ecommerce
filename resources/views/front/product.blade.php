@extends('layouts.front')
@section('title', $product->name)
@section('meta_description', $product->short_description ?: Str::limit(strip_tags($product->description), 155))
@section('content')
<div class="container">
    <div class="crumbs" style="padding-top:24px">
        <a href="{{ route('home') }}">Home</a> <x-icon name="chevron-right" size="14"/>
        @if ($product->category->parent)<a href="{{ route('category.show', $product->category->parent) }}">{{ $product->category->parent->name }}</a> <x-icon name="chevron-right" size="14"/>@endif
        <a href="{{ route('category.show', $product->category) }}">{{ $product->category->name }}</a> <x-icon name="chevron-right" size="14"/>
        <span>{{ Str::limit($product->name, 40) }}</span>
    </div>

    <div class="pd">
        {{-- Gallery --}}
        <div class="gallery">
            @php $images = array_values(array_filter(array_merge([$product->imageUrl()], $product->galleryUrls()))); @endphp
            <div class="main{{ $product->hasIllustration() ? ' cover' : '' }}">
                @if ($images)<img id="mainImage" src="{{ $images[0] }}" alt="{{ $product->name }}">
                @else <div class="ph"><x-icon name="package" size="80"/></div>@endif
                <div class="badges">
                    @if ($product->hasDiscount())<span class="chip chip-sale">−{{ $product->discountPercent() }}% OFF</span>@endif
                    @if ($product->is_featured)<span class="chip" style="background:#fff;color:var(--ink)"><x-icon name="sparkles" size="12"/> Featured</span>@endif
                </div>
            </div>
            @if (count($images) > 1)
                <div class="thumbs{{ $product->hasIllustration() ? ' cover' : '' }}">
                    @foreach ($images as $i => $url)
                        <button type="button" class="{{ $i === 0 ? 'active' : '' }}" data-src="{{ $url }}" aria-label="Image {{ $i + 1 }}"><img src="{{ $url }}" alt=""></button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Info + enquiry --}}
        <div>
            <a href="{{ route('category.show', $product->category) }}" class="chip">{{ $product->category->name }}</a>
            <h1>{{ $product->name }}</h1>
            <div class="pd-price">
                @if ($product->price !== null)
                    <span class="price">{{ money($product->displayPrice()) }}@if ($product->hasDiscount())<del>{{ money($product->price) }}</del>@endif</span>
                    @if ($product->hasDiscount())<span class="chip chip-ok">You save {{ money($product->price - $product->sale_price) }}</span>@endif
                @else
                    <span class="price" style="font-size:1.4rem">Price on request</span>
                @endif
            </div>
            @if ($product->short_description)<p class="lead">{{ $product->short_description }}</p>@endif
            <div class="pd-meta">
                @if ($product->stock > 0)<span class="chip chip-ok"><x-icon name="check" size="13"/> In stock</span>@else<span class="chip chip-muted"><x-icon name="clock" size="13"/> Available on order</span>@endif
                @if ($product->sku)<span class="chip chip-muted">SKU: {{ $product->sku }}</span>@endif
            </div>

            @if ($product->vendor->isHiddenOnStorefront())
                <div class="seller">
                    <div class="logo-img">@include('partials.placeholder', ['text' => config('shop.name')])</div>
                    <div class="grow"><span class="muted small">Sold by</span><strong>{{ config('shop.name') }} <x-icon name="verified" size="16" class="verified"/></strong></div>
                </div>
            @else
                <a href="{{ route('vendor.show', $product->vendor) }}" class="seller">
                    <div class="logo-img">@if ($product->vendor->logo)<img src="{{ Storage::url($product->vendor->logo) }}" alt="">@else @include('partials.placeholder', ['text' => $product->vendor->displayName()]) @endif</div>
                    <div class="grow"><span class="muted small">Sold by</span><strong>{{ $product->vendor->displayName() }} <x-icon name="verified" size="16" class="verified"/></strong></div>
                    <span class="link-arrow small">Visit store <x-icon name="arrow-right" size="16"/></span>
                </a>
            @endif

            <div class="enquiry" id="enquiry">
                @if (session('enquiry_sent'))
                    <div class="success-box">
                        <div class="ok"><x-icon name="check" size="32"/></div>
                        <h3 style="justify-content:center">Enquiry sent successfully!</h3>
                        <p class="muted">Thank you. <strong>{{ $product->vendor->storefrontName() }}</strong> has received your details and will contact you shortly with the best price.</p>
                        <a href="{{ route('shop') }}" class="btn btn-light">Continue browsing</a>
                    </div>
                @else
                    <h3><x-icon name="message" size="22"/> Interested? Send an enquiry</h3>
                    <p class="sub">Share your details and the seller will get back to you with price & availability.</p>
                    @php $err = $errors->enquiry; @endphp
                    <form method="POST" action="{{ route('enquiry.store', $product) }}#enquiry">
                        @csrf
                        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <div class="form-grid">
                            <div class="field full"><label for="eq-name">Full name <span class="req">*</span></label>
                                <input id="eq-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" placeholder="e.g. Rahul Sharma">
                                @if ($err->has('name'))<div class="error">{{ $err->first('name') }}</div>@endif</div>
                            <div class="field"><label for="eq-email">Email <span class="req">*</span></label>
                                <input id="eq-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="you@example.com">
                                @if ($err->has('email'))<div class="error">{{ $err->first('email') }}</div>@endif</div>
                            <div class="field"><label for="eq-phone">Phone number <span class="req">*</span></label>
                                <input id="eq-phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20" pattern="[0-9\s\-\+\(\)]{7,20}" autocomplete="tel" placeholder="+91 98765 43210">
                                @if ($err->has('phone'))<div class="error">{{ $err->first('phone') }}</div>@endif</div>
                            <div class="field"><label for="eq-qty">Quantity</label>
                                <input id="eq-qty" type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}">
                                @if ($err->has('quantity'))<div class="error">{{ $err->first('quantity') }}</div>@endif</div>
                            <div class="field full"><label for="eq-msg">Message <span class="muted small">(optional)</span></label>
                                <textarea id="eq-msg" name="message" maxlength="2000" placeholder="Any questions about size, colour, delivery or bulk pricing?">{{ old('message') }}</textarea></div>
                        </div>
                        <button class="btn btn-primary btn-lg btn-block"><x-icon name="send" size="18"/> Send Enquiry</button>
                        <div class="note"><x-icon name="shield" size="14"/> Your details are shared only with this vendor.</div>
                    </form>
                @endif
            </div>

            <div class="perks">
                <div class="perk"><span class="ic ic-violet"><x-icon name="shield" size="18"/></span>Verified seller</div>
                <div class="perk"><span class="ic ic-amber"><x-icon name="zap" size="18"/></span>Reply in 24 hours</div>
                <div class="perk"><span class="ic ic-teal"><x-icon name="tag" size="18"/></span>Best price quote</div>
            </div>
        </div>
    </div>

    @if ($product->description)
        <div class="desc">
            <h2>Product details</h2>
            <div class="prose">{{ $product->description }}</div>
        </div>
    @endif

    @if ($related->isNotEmpty())
        <section style="padding-bottom:80px">
            <div class="section-head">
                <div><span class="eyebrow"><x-icon name="layers" size="14"/> More like this</span><h2>Related products</h2></div>
                <a href="{{ route('category.show', $product->category) }}" class="link-arrow">View category <x-icon name="arrow-right" size="18"/></a>
            </div>
            <div class="product-grid">@foreach ($related as $item)@include('front._card', ['product' => $item])@endforeach</div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.thumbs button').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var img = document.getElementById('mainImage');
        img.style.opacity = 0;
        setTimeout(function () { img.src = btn.dataset.src; img.style.opacity = 1; }, 150);
        document.querySelectorAll('.thumbs button').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
    });
});
</script>
@endpush
