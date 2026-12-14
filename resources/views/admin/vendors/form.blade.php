@extends('layouts.admin')
@section('title', $vendor->exists ? 'Edit Vendor' : 'Add Vendor')
@section('content')
<div class="page-head"><h1>{{ $vendor->exists ? 'Edit Vendor' : 'Add Vendor' }}</h1>
    <a class="btn btn-light" href="{{ route('admin.vendors.index') }}"><x-icon name="arrow-left" size="16"/> Back</a></div>

<form method="POST" enctype="multipart/form-data" class="card" style="max-width:760px"
      action="{{ $vendor->exists ? route('admin.vendors.update', $vendor) : route('admin.vendors.store') }}">
    @csrf @if ($vendor->exists) @method('PUT') @endif
    <div class="card-body form-grid">
        <div class="field"><label>Contact name <span class="req">*</span></label>
            <input type="text" name="name" value="{{ old('name', $vendor->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Company / Store name</label>
            <input type="text" name="company_name" value="{{ old('company_name', $vendor->company_name) }}"></div>
        <div class="field"><label>Email (login) <span class="req">*</span></label>
            <input type="email" name="email" value="{{ old('email', $vendor->email) }}" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Phone</label>
            <input type="tel" name="phone" value="{{ old('phone', $vendor->phone) }}"></div>
        <div class="field full"><label>Address</label>
            <textarea name="address" rows="2" style="min-height:70px">{{ old('address', $vendor->address) }}</textarea></div>
        <div class="field"><label>Password @unless ($vendor->exists)<span class="req">*</span>@endunless</label>
            <input type="password" name="password" autocomplete="new-password" @unless ($vendor->exists) required @endunless>
            @if ($vendor->exists)<div class="muted small">Leave blank to keep current password.</div>@endif
            @error('password')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Confirm password</label>
            <input type="password" name="password_confirmation" autocomplete="new-password"></div>
        <div class="field full"><label>Logo</label>
            @if ($vendor->logo)<img src="{{ Storage::url($vendor->logo) }}" class="thumb mb" alt="">@endif
            <input type="file" name="logo" accept="image/*">
            @error('logo')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field full"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $vendor->is_active))> Active (can log in, products visible on store)</label></div>
        <div class="full"><button class="btn">{{ $vendor->exists ? 'Update' : 'Create' }} vendor</button></div>
    </div>
</form>
@endsection
