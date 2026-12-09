@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <div class="auth-heading">
        <span class="auth-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none"><path d="M4 6.5h16v11H4z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m5 7 7 6 7-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <p class="eyebrow">ACCOUNT RECOVERY</p>
        <h2>Reset your password</h2>
        <p class="muted">Enter your work email and we’ll send a reset link if the account exists.</p>
    </div>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf
        <label for="email">Work email</label>
        <div class="input-wrap">
            <span aria-hidden="true">@</span>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus maxlength="254" placeholder="name@company.com">
        </div>
        <button class="button button-primary button-wide" type="submit">Send reset link <span aria-hidden="true">→</span></button>
    </form>

    <p class="auth-back"><a href="{{ route('login') }}">← Back to sign in</a></p>
@endsection
