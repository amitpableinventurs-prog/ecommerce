@extends('layouts.front')
@section('content')
<section class="hero">
    <div class="container">
        <h1>Quality products from trusted vendors</h1>
        <p>Browse our marketplace, find what you need and send an enquiry — the seller will contact you directly with the best price.</p>
        <div class="flex wrap mt">
            <a href="{{ route('shop') }}" class="btn btn-lg">Browse products</a>
            <a href="{{ route('vendors.index') }}" class="btn btn-light btn-lg">Our vendors</a>
        </div>
    </div>
</section>

@if ($categories->isNotEmpty())
<section class="section"><div class="container">
    <div class="section-head"><h2>Shop by category</h2><a href="{{ route('shop') }}">All products →</a></div>
    <div class="cat-grid">
        @foreach ($categories as $category)
            <a href="{{ route('category.show', $category) }}" class="cat-tile">
                @if ($category->image)<img src="{{ Storage::url($category->image) }}" alt="">@else @include('partials.placeholder', ['text' => $category->name]) @endif
                {{ $category->name }}
            </a>
        @endforeach
    </div>
</div></section>
@endif

@if ($featured->isNotEmpty())
<section class="section" style="padding-top:0"><div class="container">
    <div class="section-head"><h2>Featured products</h2></div>
    <div class="product-grid">@foreach ($featured as $product)@include('front._card')@endforeach</div>
</div></section>
@endif

<section class="section" style="padding-top:0"><div class="container">
    <div class="section-head"><h2>New arrivals</h2><a href="{{ route('shop') }}">View all →</a></div>
    @if ($latest->isEmpty())
        <div class="card empty">No products yet. Check back soon!</div>
    @else
        <div class="product-grid">@foreach ($latest as $product)@include('front._card')@endforeach</div>
    @endif
</div></section>

@if ($vendors->isNotEmpty())
<section class="section" style="padding-top:0"><div class="container">
    <div class="section-head"><h2>Our vendors</h2><a href="{{ route('vendors.index') }}">All vendors →</a></div>
    <div class="vendor-grid">@foreach ($vendors as $vendor)@include('front._vendor-card')@endforeach</div>
</div></section>
@endif
@endsection
