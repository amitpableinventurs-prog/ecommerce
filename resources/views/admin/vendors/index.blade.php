@extends('layouts.admin')
@section('title', 'Vendors')
@section('content')
<div class="page-head"><div><h1>Vendors</h1><p>Seller accounts that can log in and manage their own products.</p></div>
    <a class="btn" href="{{ route('admin.vendors.create') }}"><x-icon name="plus" size="16"/> Add Vendor</a></div>

<form class="filters" method="GET">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, company, email…">
    <button class="btn btn-light"><x-icon name="search" size="16"/> Search</button>
</form>

<div class="card table-wrap">
    <table>
        <thead><tr><th></th><th>Vendor</th><th>Contact</th><th>Products</th><th>Enquiries</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($vendors as $vendor)
            <tr>
                <td style="width:60px">@if ($vendor->logo)<img class="thumb" src="{{ Storage::url($vendor->logo) }}" alt="">@else @include('partials.placeholder', ['text' => $vendor->displayName(), 'class' => 'thumb']) @endif</td>
                <td><strong>{{ $vendor->displayName() }}</strong>@if ($vendor->company_name)<div class="muted small">{{ $vendor->name }}</div>@endif</td>
                <td>{{ $vendor->email }}<div class="muted small">{{ $vendor->phone }}</div></td>
                <td><a href="{{ route('admin.products.index', ['vendor' => $vendor->id]) }}">{{ $vendor->products_count }}</a></td>
                <td><a href="{{ route('admin.enquiries.index', ['vendor' => $vendor->id]) }}">{{ $vendor->enquiries_count }}</a></td>
                <td><span class="badge badge-{{ $vendor->is_active ? 'active' : 'inactive' }}">{{ $vendor->is_active ? 'Active' : 'Disabled' }}</span></td>
                <td><div class="actions">
                    <a class="btn btn-light btn-sm" href="{{ route('admin.vendors.edit', $vendor) }}"><x-icon name="edit" size="14"/> Edit</a>
                    <form method="POST" action="{{ route('admin.vendors.destroy', $vendor) }}" onsubmit="return confirm('Delete this vendor AND all their products?')">@csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" title="Delete"><x-icon name="trash" size="14"/></button></form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">No vendors yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $vendors->links() }}
@endsection
