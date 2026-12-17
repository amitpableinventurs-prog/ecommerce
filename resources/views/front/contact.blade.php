@extends('layouts.front')
@section('title', 'Contact Us')
@section('meta_description', 'Contact '.config('shop.name').' — questions about products, bulk orders or customisation. We reply within 24 hours.')
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> <x-icon name="chevron-right" size="14"/> <span>Contact Us</span></div>
        <h1>Contact us</h1>
        <p class="muted" style="margin:0;max-width:640px">Questions about a product, bulk pricing, branding or delivery? Send us a message and our team will get back to you within 24 hours.</p>
    </div>
</section>

<div class="section" style="padding-top:44px"><div class="container contact-grid">
    <div class="info-cards">
        @if (config('shop.contact_phone'))
            <a class="info-card" href="tel:{{ config('shop.contact_phone') }}"><span class="ic ic-violet"><x-icon name="phone" size="22"/></span><div><span class="muted small">Call us</span><strong>{{ config('shop.contact_phone') }}</strong></div></a>
        @endif
        @if (config('shop.contact_email'))
            <a class="info-card" href="mailto:{{ config('shop.contact_email') }}"><span class="ic ic-pink"><x-icon name="mail" size="22"/></span><div><span class="muted small">Email us</span><strong>{{ config('shop.contact_email') }}</strong></div></a>
        @endif
        @if (config('shop.contact_address'))
            <div class="info-card"><span class="ic ic-teal"><x-icon name="pin" size="22"/></span><div><span class="muted small">Visit us</span><strong>{{ config('shop.contact_address') }}</strong></div></div>
        @endif
        <div class="info-card"><span class="ic ic-amber"><x-icon name="clock" size="22"/></span><div><span class="muted small">{{ config('shop.business_hours') ? 'Business hours' : 'Response time' }}</span><strong>{{ config('shop.business_hours') ?: 'We reply within 24 hours' }}</strong></div></div>

        <div class="info-tip">
            <h3><x-icon name="package" size="20"/> Asking about a specific product?</h3>
            <p class="muted">Use the <strong>Send enquiry</strong> form on the product page — it includes the product details, so you'll get a price quote faster.</p>
            <a href="{{ route('shop') }}" class="link-arrow">Browse products <x-icon name="arrow-right" size="18"/></a>
        </div>
    </div>

    <div class="enquiry" id="contact-form">
        @if (session('contact_sent'))
            <div class="success-box">
                <div class="ok"><x-icon name="check" size="32"/></div>
                <h3 style="justify-content:center">Message sent!</h3>
                <p class="muted">Thank you for getting in touch. Our team will reply to you within 24 hours.</p>
                <a href="{{ route('shop') }}" class="btn btn-light">Continue browsing</a>
            </div>
        @else
            <h3><x-icon name="send" size="22"/> Send us a message</h3>
            <p class="sub">Fill in the form and we'll get back to you by email or phone.</p>
            @php $err = $errors->contact; @endphp
            <form method="POST" action="{{ route('contact.send') }}#contact-form">
                @csrf
                <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="form-grid">
                    <div class="field full"><label for="ct-name">Full name <span class="req">*</span></label>
                        <input id="ct-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" placeholder="e.g. Rahul Sharma">
                        @if ($err->has('name'))<div class="error">{{ $err->first('name') }}</div>@endif</div>
                    <div class="field"><label for="ct-email">Email <span class="req">*</span></label>
                        <input id="ct-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="you@example.com">
                        @if ($err->has('email'))<div class="error">{{ $err->first('email') }}</div>@endif</div>
                    <div class="field"><label for="ct-phone">Phone number <span class="muted small">(optional)</span></label>
                        <input id="ct-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" pattern="[0-9\s\-\+\(\)]{7,20}" autocomplete="tel" placeholder="+91 98765 43210">
                        @if ($err->has('phone'))<div class="error">{{ $err->first('phone') }}</div>@endif</div>
                    <div class="field full"><label for="ct-subject">Subject <span class="muted small">(optional)</span></label>
                        <input id="ct-subject" type="text" name="subject" value="{{ old('subject') }}" maxlength="255" placeholder="e.g. Bulk order for 200 T-shirts">
                        @if ($err->has('subject'))<div class="error">{{ $err->first('subject') }}</div>@endif</div>
                    <div class="field full"><label for="ct-msg">Message <span class="req">*</span></label>
                        <textarea id="ct-msg" name="message" required maxlength="5000" placeholder="How can we help?">{{ old('message') }}</textarea>
                        @if ($err->has('message'))<div class="error">{{ $err->first('message') }}</div>@endif</div>
                </div>
                <button class="btn btn-primary btn-lg btn-block"><x-icon name="send" size="18"/> Send message</button>
                <div class="note"><x-icon name="lock" size="14"/> We use your details only to reply to your message.</div>
            </form>
        @endif
    </div>
</div></div>

{{-- ============ FAQ ============ --}}
<section class="section section-alt reveal">
    <div class="container" style="max-width:860px">
        <div class="section-head" style="justify-content:center;text-align:center">
            <div><span class="eyebrow"><x-icon name="message" size="14"/> FAQ</span><h2>Common questions</h2></div>
        </div>
        <div class="faq">
            <details><summary>Do I have to pay online?</summary><p>No. You send an enquiry for free and we call or email you with a quote. You pay only once you agree on the price and order details.</p></details>
            <details><summary>Is there a minimum order quantity?</summary><p>It depends on the product. Mention the quantity you need in your enquiry and we'll tell you the best price for it — single pieces and bulk orders are both welcome.</p></details>
            <details><summary>Can products be customised with our logo?</summary><p>Many products such as apparel, drinkware, bags and stationery can be branded. Tell us what you have in mind and we'll confirm the options and pricing.</p></details>
            <details><summary>How soon will I hear back?</summary><p>Usually within 24 hours on working days, by phone or email.</p></details>
        </div>
    </div>
</section>
@endsection
