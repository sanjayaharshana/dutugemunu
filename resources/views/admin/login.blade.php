<!DOCTYPE html>
<html lang="en">
<head>
    @include('admin._head')
    <title>Sign in · {{ config('association.short_name', 'DCOSA') }} Admin</title>
</head>
<body>
<div class="login">
    <div class="login__photo" style="background-image: url('{{ asset('hero/campus.webp') }}')">
        <p>{{ config('association.college') }}, {{ config('association.location') }} @if (config('association.motto'))<span>“{{ config('association.motto') }}”</span>@endif</p>
    </div>

    <main class="login__side">
        <form class="login__form" method="POST" action="{{ route('admin.login.attempt') }}">
            @csrf
            <img src="{{ asset('images/logo-256.png') }}" alt="" width="64" height="64">
            <h1>Sign in to the admin panel</h1>
            <p class="muted">{{ config('association.name') }}</p>

            @if ($errors->any())
                <div class="flash flash--err" role="alert">{{ $errors->first() }}</div>
            @endif

            <div class="field">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required autocomplete="current-password">
            </div>
            <label class="check-line"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>

            <button type="submit" class="btn btn--primary btn--block">Sign in</button>
            <a href="{{ route('home') }}" class="login__back">← Back to the website</a>
        </form>
    </main>
</div>
</body>
</html>
