<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Log in · {{ config('shop.name') }} Panel</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card card">
        <div class="card-body">
            <h1>{{ config('shop.name') }}</h1>
            <p class="muted">Admin & vendor panel — sign in to continue.</p>
            <form method="POST" action="{{ route('admin.login') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required>
                </div>
                <div class="field"><label class="check"><input type="checkbox" name="remember"> Remember me</label></div>
                <button class="btn btn-block btn-lg">Log in</button>
            </form>
            <p class="small muted mt mb0"><a href="{{ route('home') }}">← Back to store</a></p>
        </div>
    </div>
</div>
</body>
</html>
