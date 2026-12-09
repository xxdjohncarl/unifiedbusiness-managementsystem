@extends('layouts.app')

@section('title', 'New service job')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">REPAIR &amp; TECHNICAL SERVICE</p>
            <h1>New service job</h1>
            <p>Capture the customer's device and reported issue.</p>
        </div>
        <a class="button button-secondary" href="{{ route('services.index') }}">Back to jobs</a>
    </section>

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Service job could not be saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($customers->isEmpty())
        <section class="panel empty-state">
            <h2>Add a customer first</h2>
            <p>A service job must be linked to a customer.</p>
            <a class="button button-primary" href="{{ route('customers.index') }}">Manage customers</a>
        </section>
    @else
        <form method="POST" action="{{ route('services.store') }}" class="panel form-panel service-form">
            @csrf
            <div class="service-form-grid">
                <label class="form-field"><span>Customer</span><select name="customer_id" required><option value="">Choose customer</option>@foreach ($customers as $customer)<option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->name }} · {{ $customer->customer_number }}</option>@endforeach</select></label>
                <label class="form-field"><span>Customer contact</span><input name="customer_contact" value="{{ old('customer_contact') }}" maxlength="40"></label>
                <label class="form-field"><span>Device type</span><input name="device_type" value="{{ old('device_type') }}" maxlength="80" placeholder="Laptop, phone, tablet" required></label>
                <label class="form-field"><span>Brand</span><input name="device_brand" value="{{ old('device_brand') }}" maxlength="100"></label>
                <label class="form-field"><span>Model</span><input name="device_model" value="{{ old('device_model') }}" maxlength="120"></label>
                <label class="form-field"><span>Serial number</span><input name="serial_number" value="{{ old('serial_number') }}" maxlength="120"></label>
                <label class="form-field service-full-field"><span>Reported problem</span><textarea name="reported_problem" rows="4" maxlength="5000" required>{{ old('reported_problem') }}</textarea></label>
                <label class="form-field service-full-field"><span>Requested service</span><textarea name="requested_service" rows="3" maxlength="5000" required>{{ old('requested_service') }}</textarea></label>
                <label class="form-field"><span>Quoted service price</span><input name="service_price" type="number" min="0" step="0.01" value="{{ old('service_price', '0.00') }}" required></label>
                <label class="form-field"><span>Expected completion</span><input name="expected_completion_at" type="date" min="{{ today()->toDateString() }}" value="{{ old('expected_completion_at') }}"></label>
            </div>
            <button class="button button-primary" type="submit">Create service job</button>
        </form>
    @endif
@endsection
