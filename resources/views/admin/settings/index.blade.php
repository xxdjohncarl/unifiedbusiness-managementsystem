@extends('layouts.app')

@section('title', 'System settings')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">ADMINISTRATION</p>
            <h1>System settings</h1>
            <p>Set the company details shown in the workspace and on printed receipts.</p>
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Company profile</h2>
                <p>Optional contact details are only printed when provided.</p>
            </div>
        </div>
        <form class="settings-form" method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <label>Company name
                    <input type="text" name="company_name" value="{{ old('company_name', $companyProfile['company_name']) }}" required maxlength="120" autocomplete="organization">
                </label>
                <label>Contact email
                    <input type="email" name="contact_email" value="{{ old('contact_email', $companyProfile['contact_email']) }}" maxlength="254" autocomplete="email">
                </label>
                <label>Contact phone
                    <input type="tel" name="contact_phone" value="{{ old('contact_phone', $companyProfile['contact_phone']) }}" maxlength="40" autocomplete="tel">
                </label>
                <label>Receipt footer
                    <input type="text" name="receipt_footer" value="{{ old('receipt_footer', $companyProfile['receipt_footer']) }}" maxlength="500">
                </label>
                <label class="settings-full-field">Business address
                    <textarea name="address" rows="3" maxlength="500">{{ old('address', $companyProfile['address']) }}</textarea>
                </label>
            </div>
            <button class="button button-primary" type="submit">Save company settings</button>
        </form>
    </section>
@endsection
