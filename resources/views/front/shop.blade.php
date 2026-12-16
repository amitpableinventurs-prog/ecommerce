@extends('layouts.front')
@section('title', $title)
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs">
            <a href="{{ route('home') }}">Home</a> <x-icon name="chevron-right" size="14"/>
            @if ($currentVendor)
                <a href="{{ route('vendors.index') }}">Vendors</a> <x-icon name="chevron-right" size="14"/> <span>{{ $currentVendor->displayName() }}</span>
            @elseif ($currentCategory)
                <a href="{{ route('shop') }}">Shop</a> <x-icon name="chevron-right" size="14"/>
                @if ($currentCategory->parent)<a href="{{ route('category.show', $currentCategory->parent) }}">{{ $currentCategory->parent->name }}</a> <x-icon name="chevron-right" size="14"/>@endif
                <span>{{ $currentCategory->name }}</span>
            @else
                <span>Shop</span>
            @endif
        </div>

        @if ($currentVendor)
            <div class="vendor-hero" style="margin-top:18px">
                <div class="logo-img">@if ($currentVendor->logo)<img src="{{ Storage::url($currentVendor->logo) }}" alt="">@else @include('partials.placeholder', ['text' => $currentVendor->displayName()]) @endif</div>
                <div>
                    <h1 style="display:flex;align-items:center;gap:10px;margin:0 0 6px">{{ $currentVendor->displayName() }} <x-icon name="verified" size="26" class="verified"/></h1>
                    <div class="flex wrap muted small">
                        <span class="chip chip-ok"><x-icon name="shield" size="13"/> Verified vendor</span>
                        @if ($currentVendor->address)<span class="flex" style="gap:5px"><x-icon name="pin" size="15"/> {{ $currentVendor->address }}</span>@endif
                    </div>
                </div>
            </div>
        @else
            <h1>{{ request('q') ? 'Results for “'.request('q').'”' : $title }}</h1>
            <p class="muted" style="margin:0;max-width:640px">{{ $currentCategory?->description ?: 'Browse products from verified vendors and send an enquiry to get the best price.' }}</p>
        @endif
    </div>
</section>

<div class="container shop">
    <div>
        <button type="button" class="btn btn-light filter-toggle" onclick="document.getElementById('side').classList.toggle('open')"><x-icon name="sliders" size="16"/> Filters</button>
        <aside class="shop-side" id="side">
            <div class="filter-card">
                <h4>Categories</h4>
                <ul class="filter-list">
                    <li><a href="{{ $currentVendor ? route('vendor.show', $currentVendor) : route('shop', request()->only('q', 'sort', 'min_price', 'max_price')) }}" class="{{ ! $currentCategory && ! request()->query('category') ? 'active' : '' }}">All products</a></li>
                    @foreach ($categories as $cat)
                        <li><a href="{{ $currentVendor ? route('vendor.show', [$currentVendor, 'category' => $cat->id]) : route('category.show', [$cat, ...request()->only('q', 'sort', 'min_price', 'max_price')]) }}"
                               class="{{ ($currentCategory?->id === $cat->id || request()->query('category') == $cat->id) ? 'active' : '' }}">{{ $cat->name }}</a>
                            @if ($cat->children->isNotEmpty())
                                <ul>@foreach ($cat->children as $child)
                                    <li><a href="{{ $currentVendor ? route('vendor.show', [$currentVendor, 'category' => $child->id]) : route('category.show', [$child, ...request()->only('q', 'sort', 'min_price', 'max_price')]) }}"
                                           class="{{ ($currentCategory?->id === $child->id || request()->query('category') == $child->id) ? 'active' : '' }}">{{ $child->name }}</a></li>
                                @endforeach</ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="filter-card">
                <h4>Budget</h4>
                @php($priceless = request()->except(['min_price', 'max_price', 'page']))
                <ul class="filter-list">
                    <li><a href="{{ url()->current().'?'.http_build_query($priceless) }}" class="{{ $minPrice === null && $maxPrice === null ? 'active' : '' }}">Any price</a></li>
                    @foreach ($budgets as $label => [$from, $to])
                        <li><a href="{{ url()->current().'?'.http_build_query($priceless + array_filter(['min_price' => $from, 'max_price' => $to], fn ($x) => $x !== null)) }}"
                               class="{{ $minPrice == $from && $maxPrice == $to ? 'active' : '' }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
                <form method="GET" class="price-range">
                    @foreach ($priceless as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                    <label class="sr-only" for="min_price">Minimum price</label>
                    <input type="number" id="min_price" name="min_price" min="0" step="1" placeholder="₹ Min" value="{{ $minPrice !== null ? (int) $minPrice : '' }}">
                    <span>–</span>
                    <label class="sr-only" for="max_price">Maximum price</label>
                    <input type="number" id="max_price" name="max_price" min="0" step="1" placeholder="₹ Max" value="{{ $maxPrice !== null ? (int) $maxPrice : '' }}">
                    <button type="submit" class="btn btn-light">Go</button>
                </form>
            </div>
            @unless ($currentVendor)
                <div class="filter-card">
                    <h4>Vendors</h4>
                    <ul class="filter-list">
                        @foreach ($vendors as $v)
                            <li><a href="{{ route('vendor.show', $v) }}">{{ $v->displayName() }} <x-icon name="chevron-right" size="14"/></a></li>
                        @endforeach
                    </ul>
                </div>
            @endunless
        </aside>
    </div>

    <div>
        <div class="toolbar">
            <span class="count">Showing <strong>{{ $products->total() }}</strong> {{ Str::plural('product', $products->total()) }}</span>
            <form method="GET">
                @foreach (request()->except(['sort', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <label for="sort" class="sr-only">Sort by</label>
                <select id="sort" name="sort" onchange="this.form.submit()">
                    <option value="">Sort: Newest</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option>
                    <option value="name" @selected(request('sort') === 'name')>Name: A–Z</option>
                </select>
            </form>
        </div>

        @if (request('q') || $minPrice !== null || $maxPrice !== null)
            <div class="active-filters">
                @if (request('q'))<a href="{{ url()->current().'?'.http_build_query(request()->except(['q', 'page'])) }}">Search: {{ request('q') }} <x-icon name="x" size="14"/></a>@endif
                @if ($minPrice !== null || $maxPrice !== null)
                    <a href="{{ url()->current().'?'.http_build_query(request()->except(['min_price', 'max_price', 'page'])) }}">Price:
                        @if ($minPrice !== null && $maxPrice !== null) ₹{{ number_format($minPrice) }} – ₹{{ number_format($maxPrice) }}
                        @elseif ($minPrice !== null) ₹{{ number_format($minPrice) }} &amp; above
                        @else up to ₹{{ number_format($maxPrice) }}
                        @endif <x-icon name="x" size="14"/></a>
                @endif
            </div>
        @endif

        @if ($products->isEmpty())
            <div class="empty"><x-icon name="search" size="48"/><h3 style="color:var(--ink)">No products found</h3><p>Try a different search or browse another category.</p><a href="{{ route('shop') }}" class="btn btn-light">Clear filters</a></div>
        @else
            <div class="product-grid cols-3">@foreach ($products as $product)@include('front._card')@endforeach</div>
            {{ $products->links() }}
        @endif
    </div>
</div>
@endsection
