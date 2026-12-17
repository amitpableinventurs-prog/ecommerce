@extends('layouts.front')
@section('title', 'About Us')
@section('meta_description', 'About '.config('shop.name').' — corporate gifts, apparel, trophies and more from verified suppliers, with a personal price quote for every enquiry.')
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> <x-icon name="chevron-right" size="14"/> <span>About Us</span></div>
        <h1>About {{ config('shop.name') }}</h1>
        <p class="muted" style="margin:0;max-width:640px">A marketplace for corporate gifts, apparel, trophies and everyday products — where every order starts with a conversation, not a checkout.</p>
    </div>
</section>

{{-- ============ STORY ============ --}}
<section class="section reveal">
    <div class="container about-grid">
        <div>
            <span class="eyebrow"><x-icon name="sparkles" size="14"/> Our story</span>
            <h2 class="about-title">Buying in bulk should feel personal.</h2>
            <p class="lead">Whether you need fifty branded T-shirts for an event, welcome kits for new employees or trophies for an annual awards night, the right price depends on quantity, customisation and delivery. A fixed online cart can't capture that.</p>
            <p class="muted">That's why {{ config('shop.name') }} works on enquiries. Browse the catalogue, tell us what you need, and our team gets back to you with a quote that fits your order — no online payment, no obligation.</p>
            <div class="about-cta">
                <a href="{{ route('shop') }}" class="btn btn-primary btn-lg"><x-icon name="sparkles" size="18"/> Browse products</a>
                <a href="{{ route('contact') }}" class="btn btn-light btn-lg"><x-icon name="message" size="18"/> Talk to us</a>
            </div>
        </div>
        <div class="stat-cards">
            <div class="stat-card"><span class="ic ic-violet"><x-icon name="package" size="22"/></span><strong>{{ number_format($stats['products']) }}+</strong><span>Products to choose from</span></div>
            <div class="stat-card"><span class="ic ic-pink"><x-icon name="layers" size="22"/></span><strong>{{ $stats['categories'] }}</strong><span>Product categories</span></div>
            <div class="stat-card"><span class="ic ic-amber"><x-icon name="zap" size="22"/></span><strong>24 hrs</strong><span>Typical reply time</span></div>
            <div class="stat-card"><span class="ic ic-teal"><x-icon name="tag" size="22"/></span><strong>₹0</strong><span>Paid online to enquire</span></div>
        </div>
    </div>
</section>

{{-- ============ WHAT WE OFFER ============ --}}
@if ($categories->isNotEmpty())
<section class="section section-alt reveal">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow"><x-icon name="layers" size="14"/> What we offer</span><h2>Everything for gifting, teams &amp; events</h2></div>
            <a href="{{ route('shop') }}" class="link-arrow">View all products <x-icon name="arrow-right" size="18"/></a>
        </div>
        <div class="offer-list">
            @foreach ($categories as $category)
                <a href="{{ route('category.show', $category) }}" class="offer-chip"><x-icon name="check" size="16"/> {{ $category->name }}</a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ WHY US ============ --}}
<section class="section reveal">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow"><x-icon name="shield" size="14"/> Why choose us</span><h2>What you can count on</h2></div>
        </div>
        <div class="trust-grid">
            <div class="trust-item"><span class="ic ic-violet"><x-icon name="shield" size="22"/></span><div><strong>Verified sellers</strong><span>Every seller is reviewed by our team</span></div></div>
            <div class="trust-item"><span class="ic ic-pink"><x-icon name="tag" size="22"/></span><div><strong>Best price quotes</strong><span>Pricing tailored to your quantity</span></div></div>
            <div class="trust-item"><span class="ic ic-amber"><x-icon name="zap" size="22"/></span><div><strong>Fast response</strong><span>Hear back within 24 hours</span></div></div>
            <div class="trust-item"><span class="ic ic-teal"><x-icon name="lock" size="22"/></span><div><strong>Your data stays private</strong><span>Shared only to answer your enquiry</span></div></div>
        </div>
    </div>
</section>

{{-- ============ HOW IT WORKS ============ --}}
<section class="section section-alt reveal">
    <div class="container">
        <div class="promo">
            <div>
                <span class="chip chip-dark"><x-icon name="zap" size="14"/> How it works</span>
                <h2 style="margin-top:14px">Three steps to your<br>custom quote.</h2>
                <p>No sign-up and no payment online. Have a question before you enquire? Our team is happy to help.</p>
                <a href="{{ route('contact') }}" class="btn btn-light btn-lg" style="margin-top:8px">Contact us <x-icon name="arrow-right" size="18"/></a>
            </div>
            <div class="steps">
                <div class="step"><span class="n">1</span><div><strong>Pick a product</strong><span>Browse by category or search</span></div></div>
                <div class="step"><span class="n">2</span><div><strong>Send an enquiry</strong><span>Just your name, email &amp; phone</span></div></div>
                <div class="step"><span class="n">3</span><div><strong>Get the best price</strong><span>We call you back with a quote</span></div></div>
            </div>
        </div>
    </div>
</section>
@endsection
