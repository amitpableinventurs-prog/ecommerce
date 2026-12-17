<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ config('shop.name') }}</title>
    <meta name="description" content="@yield('meta_description', config('shop.name').' — multi-vendor marketplace. Send an enquiry and the seller will get back to you with the best price.')">
    <meta name="theme-color" content="#0b0820">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
</head>
<body>
<div class="topbar">
    <div class="container">
        <div class="items">
            <span><x-icon name="shield" size="14"/> Verified vendors only</span>
            <span><x-icon name="zap" size="14"/> Quotes within 24 hours</span>
            <span><x-icon name="tag" size="14"/> No online payment needed</span>
        </div>
        <div class="right">Are you a seller? <a href="{{ route('admin.login') }}">Vendor login →</a></div>
    </div>
</div>

<header class="header">
    <div class="container">
        <a href="{{ route('home') }}" class="logo"><span class="logo-mark"><x-icon name="store" size="20"/></span>{{ config('shop.name') }}</a>
        <button class="menu-btn" type="button" aria-label="Menu" onclick="document.getElementById('nav').classList.toggle('open')"><x-icon name="menu" size="24"/></button>
        <nav class="nav" id="nav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
            <a href="{{ route('shop') }}" class="{{ request()->routeIs('shop', 'category.show', 'product.show') ? 'active' : '' }}">Shop</a>
            <a href="{{ route('vendors.index') }}" class="{{ request()->routeIs('vendors.index', 'vendor.show') ? 'active' : '' }}">Vendors</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">About Us</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact Us</a>
        </nav>
        <form class="search" action="{{ route('shop') }}" method="GET" role="search">
            <x-icon name="search" size="18"/>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products, brands…" aria-label="Search products">
        </form>
        <a href="{{ route('shop') }}" class="btn btn-primary btn-sm header-cta"><x-icon name="sparkles" size="16"/> Explore</a>
    </div>
</header>

<main>@yield('content')</main>

<footer class="footer">
    <div class="container">
        <div class="cols">
            <div>
                <a href="{{ route('home') }}" class="logo"><span class="logo-mark"><x-icon name="store" size="20"/></span>{{ config('shop.name') }}</a>
                <p>A curated marketplace of verified vendors. Find a product you love, send an enquiry, and get the best price directly from the seller.</p>
            </div>
            <div>
                <h4>Explore</h4>
                <ul>
                    <li><a href="{{ route('shop') }}">All products</a></li>
                    <li><a href="{{ route('vendors.index') }}">Vendors</a></li>
                    <li><a href="{{ route('shop', ['sort' => 'price_asc']) }}">Best prices</a></li>
                    <li><a href="{{ route('about') }}">About us</a></li>
                    <li><a href="{{ route('contact') }}">Contact us</a></li>
                </ul>
            </div>
            <div>
                <h4>For sellers</h4>
                <ul>
                    <li><a href="{{ route('admin.login') }}">Vendor login</a></li>
                    <li><a href="{{ route('admin.login') }}">Manage products</a></li>
                    <li><a href="{{ route('admin.login') }}">View enquiries</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul class="contact">
                    @if (config('shop.contact_email'))<li><x-icon name="mail" size="16"/><a href="mailto:{{ config('shop.contact_email') }}">{{ config('shop.contact_email') }}</a></li>@endif
                    @if (config('shop.contact_phone'))<li><x-icon name="phone" size="16"/><a href="tel:{{ config('shop.contact_phone') }}">{{ config('shop.contact_phone') }}</a></li>@endif
                    @if (config('shop.contact_address'))<li><x-icon name="pin" size="16"/> {{ config('shop.contact_address') }}</li>@endif
                    <li><x-icon name="clock" size="16"/> Vendors reply within 24 hours</li>
                    <li><x-icon name="message" size="16"/><a href="{{ route('contact') }}">Send us a message</a></li>
                </ul>
            </div>
        </div>
        <div class="bottom">
            <span>&copy; {{ date('Y') }} {{ config('shop.name') }}. All rights reserved.</span>
            <span>Enquiry-based marketplace — no online payment required.</span>
        </div>
    </div>
</footer>

<script>
// Fade sections in as they scroll into view.
(function () {
    var els = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('in'); }); return; }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -60px 0px' });
    els.forEach(function (e) { io.observe(e); });
})();
</script>
@stack('scripts')
</body>
</html>
