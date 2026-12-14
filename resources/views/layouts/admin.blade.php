<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') · {{ config('shop.name') }} Panel</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $me = auth()->user();
    $newEnquiries = \App\Models\Enquiry::where('status', 'new')
        ->when($me->isVendor(), fn ($q) => $q->where('vendor_id', $me->id))->count();
@endphp
<div class="panel">
    <aside class="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="logo">{{ config('shop.name') }}
            <small>{{ $me->isAdmin() ? 'Admin panel' : 'Vendor panel' }}</small></a>
        <nav>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
            <div class="nav-section">Catalog</div>
            <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">{{ $me->isAdmin() ? 'Products' : 'My Products' }}</a>
            @if ($me->isAdmin())
                <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">Categories</a>
                <a href="{{ route('admin.vendors.index') }}" class="{{ request()->routeIs('admin.vendors.*') ? 'active' : '' }}">Vendors</a>
            @endif
            <div class="nav-section">Customers</div>
            <a href="{{ route('admin.enquiries.index') }}" class="{{ request()->routeIs('admin.enquiries.*') ? 'active' : '' }}">
                Enquiries @if ($newEnquiries)<span class="count">{{ $newEnquiries }}</span>@endif
            </a>
            <div class="nav-section">Account</div>
            <a href="{{ route('admin.profile.edit') }}" class="{{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">My Profile</a>
            <a href="{{ route('home') }}" target="_blank">View Store ↗</a>
        </nav>
    </aside>
    <div class="main">
        <header class="topbar">
            <div class="muted small">Signed in as <strong>{{ $me->displayName() }}</strong> · {{ ucfirst($me->role) }}</div>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf
                <button class="btn btn-light btn-sm">Log out</button>
            </form>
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
