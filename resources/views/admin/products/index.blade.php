@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div class="page-head"><div><h1>{{ auth()->user()->isAdmin() ? 'Products' : 'My Products' }}</h1><p>{{ auth()->user()->isAdmin() ? 'Every product listed on the store, across all vendors.' : 'Products you sell on the store.' }}</p></div>
    <a class="btn" href="{{ route('admin.products.create') }}"><x-icon name="plus" size="16"/> Add Product</a></div>

<form class="filters" method="GET">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or SKU…">
    <select name="category"><option value="">All categories</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    @if ($vendors->isNotEmpty())
        <select name="vendor"><option value="">All vendors</option>
            @foreach ($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor') == $v->id)>{{ $v->displayName() }}</option>@endforeach
        </select>
    @endif
    <select name="status"><option value="">Any status</option>
        <option value="active" @selected(request('status') === 'active')>Active</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Hidden</option>
    </select>
    <button class="btn btn-light"><x-icon name="filter" size="16"/> Filter</button>
    @if (request()->hasAny(['q', 'category', 'vendor', 'status']))<a class="btn btn-light" href="{{ route('admin.products.index') }}">Reset</a>@endif
</form>

<div class="card table-wrap">
    <table>
        <thead><tr><th></th><th>Product</th><th>Category</th>@if (auth()->user()->isAdmin())<th>Vendor</th>@endif<th>Price</th><th>Stock</th><th>Enquiries</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td style="width:60px">@if ($product->image)<img class="thumb" src="{{ $product->thumbUrl() }}" alt="" loading="lazy">@else @include('partials.placeholder', ['text' => $product->name, 'class' => 'thumb']) @endif</td>
                <td><strong>{{ $product->name }}</strong>
                    <div class="muted small">{{ $product->sku ? 'SKU: '.$product->sku : '' }}</div></td>
                <td>{{ $product->category?->name }}</td>
                @if (auth()->user()->isAdmin())<td>{{ $product->vendor?->displayName() }}</td>@endif
                <td>@if ($product->price !== null){{ money($product->displayPrice()) }}@if ($product->hasDiscount())<div class="muted small"><del>{{ money($product->price) }}</del></div>@endif @else <span class="muted">On request</span>@endif</td>
                <td>{{ $product->stock }}</td>
                <td><a href="{{ route('admin.enquiries.index', ['q' => $product->name]) }}">{{ $product->enquiries_count }}</a></td>
                <td>
                    <span class="badge badge-{{ $product->is_active ? 'active' : 'inactive' }}">{{ $product->is_active ? 'Active' : 'Hidden' }}</span>
                    @if ($product->is_featured)<span class="badge badge-featured">Featured</span>@endif
                </td>
                <td><div class="actions">
                    @if ($product->is_active)<a class="btn btn-light btn-sm" target="_blank" href="{{ route('product.show', $product) }}" title="View on store"><x-icon name="eye" size="14"/></a>@endif
                    <a class="btn btn-light btn-sm" href="{{ route('admin.products.edit', $product) }}"><x-icon name="edit" size="14"/> Edit</a>
                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" title="Delete"><x-icon name="trash" size="14"/></button></form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="9" class="empty">No products found. <a href="{{ route('admin.products.create') }}">Add your first product</a>.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $products->links() }}
@endsection
