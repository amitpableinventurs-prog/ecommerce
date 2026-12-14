<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ config('shop.name') }}</title>
    <meta name="description" content="@yield('meta_description', config('shop.name').' — multi-vendor marketplace. Send an enquiry and the seller will get back to you.')">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a href="{{ route('home') }}" class="brand">{{ config('shop.name') }}<span>.</span></a>
        <nav class="site-nav">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('shop') }}">Shop</a>
            <a href="{{ route('vendors.index') }}">Vendors</a>
        </nav>
        <form class="header-search" action="{{ route('shop') }}" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products…" aria-label="Search products">
        </form>
    </div>
</header>

@yield('content')

<footer class="site-footer">
    <div class="container flex between wrap">
        <div>
            <strong style="color:#fff">{{ config('shop.name') }}</strong><br>
            Browse products from trusted vendors and send an enquiry — the seller will contact you.
        </div>
        <div class="small">
            @if (config('shop.contact_email'))<a href="mailto:{{ config('shop.contact_email') }}">{{ config('shop.contact_email') }}</a><br>@endif
            @if (config('shop.contact_phone'))<a href="tel:{{ config('shop.contact_phone') }}">{{ config('shop.contact_phone') }}</a><br>@endif
            &copy; {{ date('Y') }} {{ config('shop.name') }} · <a href="{{ route('admin.login') }}">Vendor login</a>
        </div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
