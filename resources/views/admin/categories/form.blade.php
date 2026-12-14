@extends('layouts.admin')
@section('title', $category->exists ? 'Edit Category' : 'Add Category')
@section('content')
<div class="page-head"><h1>{{ $category->exists ? 'Edit Category' : 'Add Category' }}</h1>
    <a class="btn btn-light" href="{{ route('admin.categories.index') }}"><x-icon name="arrow-left" size="16"/> Back</a></div>

<form method="POST" enctype="multipart/form-data" class="card" style="max-width:760px"
      action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf @if ($category->exists) @method('PUT') @endif
    <div class="card-body form-grid">
        <div class="field"><label>Name <span class="req">*</span></label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Slug <span class="muted small">(auto if blank)</span></label>
            <input type="text" name="slug" value="{{ old('slug', $category->slug) }}"></div>
        <div class="field"><label>Parent category</label>
            <select name="parent_id">
                <option value="">— None (top level) —</option>
                @foreach ($parents as $p)
                    <option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->fullName() }}</option>
                @endforeach
            </select>
            @error('parent_id')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Sort order</label>
            <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}"></div>
        <div class="field full"><label>Description</label>
            <textarea name="description">{{ old('description', $category->description) }}</textarea></div>
        <div class="field full"><label>Image</label>
            @if ($category->image)<img src="{{ Storage::url($category->image) }}" class="thumb mb" alt="">@endif
            <input type="file" name="image" accept="image/*">
            @error('image')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field full"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Active (visible on store)</label></div>
        <div class="full"><button class="btn">{{ $category->exists ? 'Update' : 'Create' }} category</button></div>
    </div>
</form>
@endsection
