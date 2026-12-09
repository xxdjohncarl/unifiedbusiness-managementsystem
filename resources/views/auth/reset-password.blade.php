@extends('layouts.guest')

@section('title', 'Choose a new password')

@section('content')
    <div class="auth-heading">
        <span class="auth-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 10V7a4 4 0 1 1 8 0v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
        </span>
        <p class="eyebrow">ACCOUNT RECOVERY</p>
        <h2>Choose a new password</h2>
        <p class="muted">Use at least 12 characters with letters and numbers.</p>
    </div>

    @if ($errors->any())
        <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Work email</label>
        <div class="input-wrap">
            <span aria-hidden="true">@</span>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required maxlength="254">
        </div>
        <label for="password">New password</label>
        <div class="input-wrap">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 10V7a4 4 0 1 1 8 0v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="12">
        </div>
        <label for="password_confirmation">Confirm new password</label>
        <div class="input-wrap">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 10V7a4 4 0 1 1 8 0v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
        </div>
        <button class="button button-primary button-wide" type="submit">Update password <span aria-hidden="true">→</span></button>
    </form>

    <p class="auth-back"><a href="{{ route('login') }}">← Back to sign in</a></p>
@endsection
