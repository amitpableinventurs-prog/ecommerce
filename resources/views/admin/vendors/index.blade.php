@extends('layouts.admin')
@section('title', 'Vendors')
@section('content')
<div class="page-head"><h1>Vendors</h1>
    <a class="btn" href="{{ route('admin.vendors.create') }}">+ Add Vendor</a></div>

<form class="filters" method="GET">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, company, email…">
    <button class="btn btn-light">Search</button>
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
                    <a class="btn btn-light btn-sm" href="{{ route('admin.vendors.edit', $vendor) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.vendors.destroy', $vendor) }}" onsubmit="return confirm('Delete this vendor AND all their products?')">@csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">Delete</button></form>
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
