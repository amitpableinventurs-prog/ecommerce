@extends('layouts.admin')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@section('content')
<div class="page-head"><h1>{{ $product->exists ? 'Edit Product' : 'Add Product' }}</h1>
    <a class="btn btn-light" href="{{ route('admin.products.index') }}"><x-icon name="arrow-left" size="16"/> Back</a></div>

@if ($categories->isEmpty())
    <div class="alert alert-error">There are no categories yet. @if (auth()->user()->isAdmin())<a href="{{ route('admin.categories.create') }}">Create a category</a> first.@else Ask the admin to create one.@endif</div>
@endif

<form method="POST" enctype="multipart/form-data"
      action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="grid" style="grid-template-columns:minmax(0,2fr) minmax(260px,1fr);align-items:start">
        <div class="card"><div class="card-body form-grid">
            <div class="field full"><label>Product name <span class="req">*</span></label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required>
                @error('name')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field"><label>Slug <span class="muted small">(auto if blank)</span></label>
                <input type="text" name="slug" value="{{ old('slug', $product->slug) }}"></div>
            <div class="field"><label>SKU</label>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}"></div>
            <div class="field full"><label>Short description</label>
                <input type="text" name="short_description" maxlength="500" value="{{ old('short_description', $product->short_description) }}">
                @error('short_description')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field full"><label>Full description</label>
                <textarea name="description" rows="8">{{ old('description', $product->description) }}</textarea></div>
            <div class="field"><label>Price ({{ config('shop.currency') }}) <span class="muted small">blank = price on request</span></label>
                <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}">
                @error('price')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field"><label>Sale price ({{ config('shop.currency') }})</label>
                <input type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}">
                @error('sale_price')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field"><label>Stock quantity</label>
                <input type="number" min="0" name="stock" value="{{ old('stock', $product->stock) }}"></div>
        </div></div>

        <div>
            <div class="card mb"><div class="card-body">
                @if (auth()->user()->isAdmin())
                    <div class="field"><label>Vendor <span class="req">*</span></label>
                        <select name="vendor_id" required>
                            <option value="">— Select vendor —</option>
                            @foreach ($vendors as $v)<option value="{{ $v->id }}" @selected(old('vendor_id', $product->vendor_id) == $v->id)>{{ $v->displayName() }}</option>@endforeach
                        </select>
                        @error('vendor_id')<div class="error">{{ $message }}</div>@enderror</div>
                @endif
                <div class="field"><label>Category <span class="req">*</span></label>
                    <select name="category_id" required>
                        <option value="">— Select category —</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->fullName() }}</option>@endforeach
                    </select>
                    @error('category_id')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Active (visible on store)</label></div>
                @if (auth()->user()->isAdmin())
                    <div class="field"><label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> Featured on home page</label></div>
                @endif
                <button class="btn btn-block">{{ $product->exists ? 'Update' : 'Save' }} product</button>
            </div></div>

            <div class="card"><div class="card-body">
                <div class="field"><label>Main image</label>
                    @if ($product->image)<img src="{{ $product->imageUrl() }}" alt="" style="width:100%;border-radius:8px;margin-bottom:8px">@endif
                    <input type="file" name="image" accept="image/*">
                    @error('image')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field mb0"><label>Gallery images <span class="muted small">(up to 8)</span></label>
                    @if (! empty($product->gallery))
                        <div class="gallery-edit mb">
                            @foreach ($product->gallery as $path)
                                <label><img src="{{ Storage::url($path) }}" alt=""><input type="checkbox" name="remove_gallery[]" value="{{ $path }}"> remove</label>
                            @endforeach
                        </div>
                    @endif
                    <input type="file" name="gallery[]" accept="image/*" multiple>
                    @error('gallery')<div class="error">{{ $message }}</div>@enderror
                    @error('gallery.*')<div class="error">{{ $message }}</div>@enderror</div>
            </div></div>
        </div>
    </div>
</form>
@endsection
