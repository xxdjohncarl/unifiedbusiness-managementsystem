@extends('layouts.app')

@section('title', 'Customers')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">CUSTOMER RELATIONSHIPS</p>
            <h1>Customers</h1>
            <p>Maintain customer contact details for sales and repair jobs.</p>
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Customer could not be saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('customers.store') }}" class="panel supplier-form">
        @csrf
        <div class="panel-heading"><div><h2>Add customer</h2><p>Customer numbers are generated automatically.</p></div></div>
        <div class="supplier-form-grid">
            <label class="form-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="form-field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" maxlength="254"></label>
            <label class="form-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="40"></label>
            <label class="form-field"><span>Address</span><input name="address" value="{{ old('address') }}" maxlength="2000"></label>
        </div>
        <button class="button button-primary" type="submit">Add customer</button>
    </form>

    <section class="panel inventory-panel supplier-list-panel">
        <form class="inventory-filters" method="GET" action="{{ route('customers.index') }}">
            <label class="search-control"><span aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $search }}" placeholder="Search name, customer number, or contact"></label>
            <button class="button button-secondary" type="submit">Search</button>
        </form>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Customer</th><th>Customer number</th><th>Phone</th><th>Email</th></tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td><strong>{{ $customer->name }}</strong></td>
                            <td>{{ $customer->customer_number }}</td>
                            <td>{{ $customer->phone ?? '—' }}</td>
                            <td>{{ $customer->email ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="4">No customers match this search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($customers->hasPages())
            <nav class="pagination-wrap" aria-label="Customer pages">
                @if ($customers->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $customers->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $customers->currentPage() }} of {{ $customers->lastPage() }}</span>
                @if ($customers->hasMorePages())
                    <a class="page-button" href="{{ $customers->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
