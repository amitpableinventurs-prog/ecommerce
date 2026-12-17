<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') · {{ config('shop.name') }} Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php
    $me = auth()->user();
    $newEnquiries = \App\Models\Enquiry::where('status', 'new')
        ->when($me->isVendor(), fn ($q) => $q->where('vendor_id', $me->id))->count();
    $newMessages = $me->isAdmin() ? \App\Models\ContactMessage::unread()->count() : 0;
    $nav = fn ($pattern) => request()->routeIs($pattern) ? 'active' : '';
@endphp
<div class="panel">
    <aside class="sidebar" id="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="logo">
            <span class="logo-mark"><x-icon name="store" size="20"/></span>
            <span>{{ config('shop.name') }}<small>{{ $me->isAdmin() ? 'Admin panel' : 'Vendor panel' }}</small></span>
        </a>
        <nav>
            <a href="{{ route('admin.dashboard') }}" class="{{ $nav('admin.dashboard') }}"><x-icon name="grid" size="18"/> Dashboard</a>
            <div class="nav-section">Catalog</div>
            <a href="{{ route('admin.products.index') }}" class="{{ $nav('admin.products.*') }}"><x-icon name="package" size="18"/> {{ $me->isAdmin() ? 'Products' : 'My Products' }}</a>
            @if ($me->isAdmin())
                <a href="{{ route('admin.categories.index') }}" class="{{ $nav('admin.categories.*') }}"><x-icon name="layers" size="18"/> Categories</a>
                <a href="{{ route('admin.vendors.index') }}" class="{{ $nav('admin.vendors.*') }}"><x-icon name="users" size="18"/> Vendors</a>
            @endif
            <div class="nav-section">Customers</div>
            <a href="{{ route('admin.enquiries.index') }}" class="{{ $nav('admin.enquiries.*') }}">
                <x-icon name="inbox" size="18"/> Enquiries @if ($newEnquiries)<span class="count">{{ $newEnquiries }}</span>@endif
            </a>
            @if ($me->isAdmin())
                <a href="{{ route('admin.messages.index') }}" class="{{ $nav('admin.messages.*') }}">
                    <x-icon name="mail" size="18"/> Contact messages @if ($newMessages)<span class="count">{{ $newMessages }}</span>@endif
                </a>
            @endif
            <div class="nav-section">Account</div>
            <a href="{{ route('admin.profile.edit') }}" class="{{ $nav('admin.profile.*') }}"><x-icon name="user" size="18"/> My Profile</a>
            <a href="{{ route('home') }}" target="_blank"><x-icon name="external" size="18"/> View Store</a>
        </nav>
        <div class="side-foot">
            <strong>Need a new product live?</strong>
            <span class="small">Add it once and it shows on the store instantly.</span>
            <a href="{{ route('admin.products.create') }}" class="btn btn-sm"><x-icon name="plus" size="15"/> Add product</a>
        </div>
    </aside>
    <div class="main">
        <header class="topbar">
            <div class="crumb">
                <button class="menu-btn" type="button" aria-label="Menu" onclick="document.getElementById('sidebar').classList.toggle('open')"><x-icon name="menu" size="20"/></button>
                @yield('title', 'Dashboard')
            </div>
            <div class="user-chip">
                <span class="avatar">@if ($me->logo)<img src="{{ Storage::url($me->logo) }}" alt="">@else{{ mb_strtoupper(mb_substr($me->displayName(), 0, 1)) }}@endif</span>
                <span class="who"><strong>{{ $me->displayName() }}</strong><span>{{ $me->role }}</span></span>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf
                    <button class="btn btn-light btn-sm" title="Log out"><x-icon name="logout" size="15"/> Log out</button>
                </form>
            </div>
        </header>
        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
