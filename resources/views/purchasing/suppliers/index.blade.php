@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">SUPPLY &amp; RECEIVING</p>
            <h1>Suppliers</h1>
            <p>Maintain vendors used for purchase orders.</p>
        </div>
        <a class="button button-secondary" href="{{ route('purchasing.orders.index') }}">Back to orders</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Supplier could not be saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if (auth()->user()->hasPermission('purchasing.manage'))
        <form method="POST" action="{{ route('purchasing.suppliers.store') }}" class="panel supplier-form">
            @csrf
            <div class="panel-heading"><div><h2>Add supplier</h2><p>Supplier codes are generated automatically.</p></div></div>
            <div class="supplier-form-grid">
                <label class="form-field"><span>Supplier name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
                <label class="form-field"><span>Contact person</span><input name="contact_person" value="{{ old('contact_person') }}" maxlength="255"></label>
                <label class="form-field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" maxlength="254"></label>
                <label class="form-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="40"></label>
                <label class="form-field"><span>Tax ID</span><input name="tax_id" value="{{ old('tax_id') }}" maxlength="80"></label>
                <label class="form-field"><span>Payment terms (days)</span><input name="payment_terms_days" type="number" min="0" max="3650" value="{{ old('payment_terms_days', 0) }}" required></label>
                <label class="form-field supplier-address"><span>Address</span><textarea name="address" rows="3" maxlength="2000">{{ old('address') }}</textarea></label>
            </div>
            <button class="button button-primary" type="submit">Add supplier</button>
        </form>
    @endif

    <section class="panel inventory-panel supplier-list-panel">
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Supplier</th><th>Code</th><th>Contact</th><th>Payment terms</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td><strong>{{ $supplier->name }}</strong><small>{{ $supplier->email ?? 'No email' }}</small></td>
                            <td>{{ $supplier->supplier_code }}</td>
                            <td>{{ $supplier->contact_person ?? '—' }}<small>{{ $supplier->phone ?? 'No phone' }}</small></td>
                            <td>{{ $supplier->payment_terms_days }} days</td>
                            <td><span class="status-badge {{ $supplier->is_active ? 'status-active' : 'status-inactive' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="5">No suppliers have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($suppliers->hasPages())
            <nav class="pagination-wrap" aria-label="Supplier pages">
                @if ($suppliers->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $suppliers->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $suppliers->currentPage() }} of {{ $suppliers->lastPage() }}</span>
                @if ($suppliers->hasMorePages())
                    <a class="page-button" href="{{ $suppliers->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
