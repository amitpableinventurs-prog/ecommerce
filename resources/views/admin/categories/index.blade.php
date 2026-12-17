@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
<div class="page-head"><div><h1>Categories</h1><p>Organise products into categories and sub-categories.</p></div>
    <a class="btn" href="{{ route('admin.categories.create') }}"><x-icon name="plus" size="16"/> Add Category</a></div>

<form class="filters" method="GET">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search categories…">
    <button class="btn btn-light"><x-icon name="search" size="16"/> Search</button>
</form>

<div class="card table-wrap">
    <table>
        <thead><tr><th></th><th>Name</th><th>Parent</th><th>Products</th><th>Order</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($categories as $category)
            <tr>
                <td style="width:60px">@if ($category->image)<img class="thumb" src="{{ \App\Support\Thumbnail::url($category->image) }}" alt="" loading="lazy">@else @include('partials.placeholder', ['text' => $category->name, 'class' => 'thumb']) @endif</td>
                <td><strong>{{ $category->name }}</strong><div class="muted small">/{{ $category->slug }}</div></td>
                <td>{{ $category->parent?->name ?? '—' }}</td>
                <td>{{ $category->products_count }}</td>
                <td>{{ $category->sort_order }}</td>
                <td><span class="badge badge-{{ $category->is_active ? 'active' : 'inactive' }}">{{ $category->is_active ? 'Active' : 'Hidden' }}</span></td>
                <td><div class="actions">
                    <a class="btn btn-light btn-sm" href="{{ route('admin.categories.edit', $category) }}"><x-icon name="edit" size="14"/> Edit</a>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" title="Delete"><x-icon name="trash" size="14"/></button></form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">No categories yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $categories->links() }}
@endsection
