<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Log in · {{ config('shop.name') }} Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="auth">
    <div class="auth-art">
        <a href="{{ route('home') }}" class="logo"><span class="logo-mark"><x-icon name="store" size="20"/></span>{{ config('shop.name') }}</a>
        <div>
            <h2>Manage your store and never miss a customer enquiry.</h2>
            <p>One panel for admins and vendors: add products, organise categories and follow up on every lead.</p>
            <div class="auth-points">
                <div><x-icon name="package" size="20"/> Add products with images in seconds</div>
                <div><x-icon name="inbox" size="20"/> Customer enquiries with name, email & phone</div>
                <div><x-icon name="trending" size="20"/> Track every lead from new to closed</div>
            </div>
        </div>
        <span class="small" style="color:#94a3b8">&copy; {{ date('Y') }} {{ config('shop.name') }}</span>
    </div>
    <div class="auth-form">
        <div class="auth-card">
            <h1>Welcome back 👋</h1>
            <p class="muted">Sign in to the admin & vendor panel.</p>
            <form method="POST" action="{{ route('admin.login') }}" style="margin-top:28px">
                @csrf
                <div class="field">
                    <label for="email">Email address</label>
                    <div class="input-icon"><x-icon name="mail" size="18"/>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@company.com" autocomplete="email"></div>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-icon"><x-icon name="lock" size="18"/>
                        <input id="password" type="password" name="password" required placeholder="••••••••" autocomplete="current-password"></div>
                </div>
                <div class="field"><label class="check" style="border:0;padding:0;background:none"><input type="checkbox" name="remember"> Keep me signed in</label></div>
                <button class="btn btn-block btn-lg">Log in <x-icon name="arrow-right" size="18"/></button>
            </form>
            <p class="small muted" style="margin-top:24px;text-align:center"><a href="{{ route('home') }}"><x-icon name="arrow-left" size="14"/> Back to store</a></p>
        </div>
    </div>
</div>
</body>
</html>
