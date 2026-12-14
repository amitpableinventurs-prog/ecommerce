@extends('layouts.front')
@section('title', $title)
@section('content')
<div class="container shop-layout">
    <aside class="shop-side">
        <div class="card"><div class="card-body">
            <h3>Categories</h3>
            <ul>
                <li><a href="{{ route('shop', request()->except(['category', 'page'])) }}" class="{{ ! $currentCategory && ! request('category') ? 'active' : '' }}">All products</a></li>
                @foreach ($categories as $cat)
                    <li><a href="{{ route('category.show', $cat) }}" class="{{ $currentCategory?->id === $cat->id ? 'active' : '' }}">{{ $cat->name }}</a>
                        @if ($cat->children->isNotEmpty())
                            <ul>@foreach ($cat->children as $child)
                                <li><a href="{{ route('category.show', $child) }}" class="{{ $currentCategory?->id === $child->id ? 'active' : '' }}">{{ $child->name }}</a></li>
                            @endforeach</ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div></div>
        @unless ($currentVendor)
        <div class="card"><div class="card-body">
            <h3>Vendors</h3>
            <ul>
                @foreach ($vendors as $v)
                    <li><a href="{{ route('vendor.show', $v) }}">{{ $v->displayName() }}</a></li>
                @endforeach
            </ul>
        </div></div>
        @endunless
    </aside>

    <div>
        @if ($currentVendor)
            <div class="card mb"><div class="card-body flex">
                @if ($currentVendor->logo)<img src="{{ Storage::url($currentVendor->logo) }}" class="thumb" style="width:64px;height:64px;border-radius:50%" alt="">@else @include('partials.placeholder', ['text' => $currentVendor->displayName(), 'class' => 'thumb']) @endif
                <div><h1 class="mb0">{{ $currentVendor->displayName() }}</h1>
                    @if ($currentVendor->address)<div class="muted small">{{ $currentVendor->address }}</div>@endif</div>
            </div></div>
        @else
            <h1>{{ $title }}</h1>
            @if ($currentCategory?->description)<p class="muted">{{ $currentCategory->description }}</p>@endif
        @endif

        <form class="filters" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search…">
            <select name="sort" onchange="this.form.submit()">
                <option value="">Newest first</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option>
                <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
            </select>
            <button class="btn btn-light">Apply</button>
            <span class="muted small" style="align-self:center">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</span>
        </form>

        @if ($products->isEmpty())
            <div class="card empty">No products match your search.</div>
        @else
            <div class="product-grid">@foreach ($products as $product)@include('front._card')@endforeach</div>
            {{ $products->links() }}
        @endif
    </div>
</div>
@endsection
