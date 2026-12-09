@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="auth-heading">
        <span class="auth-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none"><path d="M15 8V5.8A2.8 2.8 0 0 0 12.2 3h-5A2.2 2.2 0 0 0 5 5.2v13.6A2.2 2.2 0 0 0 7.2 21h5a2.8 2.8 0 0 0 2.8-2.8V16M10 12h11m0 0-3.5-3.5M21 12l-3.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <p class="eyebrow">WELCOME BACK</p>
        <h2>Sign in to your account</h2>
        <p class="muted">Use your work email and password to continue.</p>
    </div>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">We couldn’t sign you in.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
        @csrf
        <label for="email">Work email</label>
        <div class="input-wrap">
            <span aria-hidden="true">@</span>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus maxlength="254" placeholder="name@company.com">
        </div>

        <div class="field-heading">
            <label for="password">Password</label>
            <a href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <div class="input-wrap">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 10V7a4 4 0 1 1 8 0v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password">
        </div>

        <label class="checkbox-row" for="remember">
            <input id="remember" name="remember" type="checkbox" value="1">
            <span>Keep me signed in on this device</span>
        </label>

        <button class="button button-primary button-wide" type="submit">Sign in <span aria-hidden="true">→</span></button>
    </form>

    <div class="auth-divider"><span>ACCOUNT ACCESS</span></div>
    <p class="auth-help">Need access? Contact your system administrator to set up an account.</p>
@endsection
