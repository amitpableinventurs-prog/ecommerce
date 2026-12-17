@extends('layouts.front')
@section('content')
{{-- ============ HERO ============ --}}
<section class="hero">
    <div class="grid-bg"></div>
    <div class="container">
        <div>
            <span class="chip chip-dark"><x-icon name="sparkles" size="14"/> {{ $stats['products'] }}+ products from verified sellers</span>
            <h1>Find it. Enquire.<br><span class="grad-text">Get the best price.</span></h1>
            <p class="lead">Discover quality products from trusted vendors. No checkout, no payment — just send an enquiry and the seller will call you back with their best offer.</p>
            <div class="ctas">
                <a href="{{ route('shop') }}" class="btn btn-primary btn-lg">Start exploring <x-icon name="arrow-right" size="18"/></a>
                <a href="{{ route('vendors.index') }}" class="btn btn-ghost btn-lg"><x-icon name="store" size="18"/> Meet our vendors</a>
            </div>
            <div class="hero-stats">
                <div><strong>{{ $stats['products'] }}+</strong><span>Products listed</span></div>
                <div><strong>{{ $stats['vendors'] }}</strong><span>Verified vendors</span></div>
                <div><strong>{{ $stats['categories'] }}</strong><span>Categories</span></div>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            @foreach ($heroProducts as $i => $hp)
                <a href="{{ route('product.show', $hp) }}" class="hero-card c{{ $i + 1 }}{{ $hp->hasIllustration() ? ' cover' : '' }}" tabindex="-1"><img src="{{ $hp->thumbUrl() }}" alt=""></a>
            @endforeach
            <div class="float-pill p1"><span class="dot" style="background:#059669"><x-icon name="check" size="18"/></span><div><strong>Enquiry sent!</strong><span class="muted small">Vendor will call you soon</span></div></div>
            <div class="float-pill p2"><span class="dot" style="background:#db2777"><x-icon name="tag" size="18"/></span><div><strong>Up to 25% off</strong><span class="muted small">On featured picks</span></div></div>
        </div>
    </div>
</section>

{{-- ============ TRUST ============ --}}
<section class="trust">
    <div class="container">
        <div class="trust-grid">
            <div class="trust-item"><span class="ic ic-violet"><x-icon name="shield" size="22"/></span><div><strong>Verified vendors</strong><span>Every seller is reviewed by our team</span></div></div>
            <div class="trust-item"><span class="ic ic-pink"><x-icon name="tag" size="22"/></span><div><strong>Best price quotes</strong><span>Negotiate directly with the seller</span></div></div>
            <div class="trust-item"><span class="ic ic-amber"><x-icon name="zap" size="22"/></span><div><strong>Fast response</strong><span>Hear back within 24 hours</span></div></div>
            <div class="trust-item"><span class="ic ic-teal"><x-icon name="message" size="22"/></span><div><strong>No payment online</strong><span>Enquire free, pay only when you agree</span></div></div>
        </div>
    </div>
</section>

{{-- ============ CATEGORIES ============ --}}
@if ($categories->isNotEmpty())
<section class="section reveal">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow"><x-icon name="layers" size="14"/> Categories</span><h2>Shop by category</h2></div>
            <a href="{{ route('shop') }}" class="link-arrow">Browse all <x-icon name="arrow-right" size="18"/></a>
        </div>
        <div class="cat-grid">
            @foreach ($categories as $category)
                <a href="{{ route('category.show', $category) }}" class="cat-card">
                    @if ($category->image)<img src="{{ \App\Support\Thumbnail::url($category->image) }}" alt="" loading="lazy" decoding="async">@else <div class="ph"><x-icon name="layers" size="56"/></div>@endif
                    <div class="info">
                        <div><h3>{{ $category->name }}</h3><span class="count">{{ $category->visible_products_count }} {{ Str::plural('product', $category->visible_products_count) }}</span></div>
                        <span class="go"><x-icon name="arrow-right" size="18"/></span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ FEATURED ============ --}}
@if ($featured->isNotEmpty())
<section class="section section-alt reveal">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow"><x-icon name="sparkles" size="14"/> Hand-picked</span><h2>Featured products</h2></div>
            <a href="{{ route('shop') }}" class="link-arrow">View all <x-icon name="arrow-right" size="18"/></a>
        </div>
        <div class="product-grid">@foreach ($featured as $product)@include('front._card')@endforeach</div>
    </div>
</section>
@endif

{{-- ============ HOW IT WORKS ============ --}}
<section class="section reveal">
    <div class="container">
        <div class="promo">
            <div>
                <span class="chip chip-dark"><x-icon name="zap" size="14"/> How it works</span>
                <h2 style="margin-top:14px">Bulk order or a single piece —<br>get a custom quote.</h2>
                <p>Skip the cart. Tell the vendor what you need and they'll reach out with pricing, availability and delivery options tailored for you.</p>
                <a href="{{ route('shop') }}" class="btn btn-light btn-lg" style="margin-top:8px">Find a product <x-icon name="arrow-right" size="18"/></a>
            </div>
            <div class="steps">
                <div class="step"><span class="n">1</span><div><strong>Pick a product</strong><span>Browse by category or vendor</span></div></div>
                <div class="step"><span class="n">2</span><div><strong>Send an enquiry</strong><span>Just your name, email & phone</span></div></div>
                <div class="step"><span class="n">3</span><div><strong>Get the best price</strong><span>The vendor calls you back directly</span></div></div>
            </div>
        </div>
    </div>
</section>

{{-- ============ NEW ARRIVALS ============ --}}
<section class="section section-alt reveal">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow"><x-icon name="clock" size="14"/> Just in</span><h2>New arrivals</h2></div>
            <a href="{{ route('shop') }}" class="link-arrow">See everything <x-icon name="arrow-right" size="18"/></a>
        </div>
        @if ($latest->isEmpty())
            <div class="empty"><x-icon name="package" size="48"/><p>No products yet — check back soon!</p></div>
        @else
            <div class="product-grid">@foreach ($latest as $product)@include('front._card')@endforeach</div>
        @endif
    </div>
</section>

{{-- ============ VENDORS ============ --}}
@if ($vendors->isNotEmpty())
<section class="section reveal">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow"><x-icon name="users" size="14"/> Trusted sellers</span><h2>Meet our vendors</h2></div>
            <a href="{{ route('vendors.index') }}" class="link-arrow">All vendors <x-icon name="arrow-right" size="18"/></a>
        </div>
        <div class="vendor-grid">@foreach ($vendors as $vendor)@include('front._vendor-card')@endforeach</div>
    </div>
</section>
@endif

{{-- ============ SELLER CTA ============ --}}
<section class="section-sm reveal" style="padding-bottom:80px">
    <div class="container">
        <div class="seller-cta">
            <div>
                <h2>Want to sell on {{ config('shop.name') }}?</h2>
                <p>List your products, receive customer enquiries and grow your business.</p>
            </div>
            <a href="{{ route('admin.login') }}" class="btn btn-lg">Vendor login <x-icon name="arrow-right" size="18"/></a>
        </div>
    </div>
</section>
@endsection
