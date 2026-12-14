@extends('layouts.admin')
@section('title', 'My Profile')
@section('content')
<div class="page-head"><h1>My Profile</h1></div>
<form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="card" style="max-width:760px">
    @csrf @method('PUT')
    <div class="card-body form-grid">
        <div class="field"><label>Name <span class="req">*</span></label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Email <span class="req">*</span></label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Company / Store name</label>
            <input type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}"></div>
        <div class="field"><label>Phone</label>
            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}"></div>
        <div class="field full"><label>Address</label>
            <textarea name="address" rows="2" style="min-height:70px">{{ old('address', $user->address) }}</textarea></div>
        <div class="field full"><label>Logo</label>
            @if ($user->logo)<img src="{{ Storage::url($user->logo) }}" class="thumb mb" alt="">@endif
            <input type="file" name="logo" accept="image/*">
            @error('logo')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="full"><h3>Change password</h3><p class="muted small">Leave blank to keep the current password.</p></div>
        <div class="field full"><label>Current password</label>
            <input type="password" name="current_password" autocomplete="current-password">
            @error('current_password')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>New password</label>
            <input type="password" name="password" autocomplete="new-password">
            @error('password')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label>Confirm new password</label>
            <input type="password" name="password_confirmation" autocomplete="new-password"></div>
        <div class="full"><button class="btn">Save profile</button></div>
    </div>
</form>
@endsection
