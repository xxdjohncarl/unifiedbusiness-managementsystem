@extends('layouts.app')

@section('title', 'Sales')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">POINT OF SALE</p>
            <h1>Sales</h1>
            <p>Review completed checkouts and ring up a new sale.</p>
        </div>
        @if (auth()->user()->hasPermission('sales.create'))
            <a class="button button-primary" href="{{ route('sales.create') }}">＋ New sale</a>
        @endif
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="inventory-stats">
        <div><span>Completed today</span><strong>{{ number_format($saleCountToday) }}</strong></div>
        <div><span>Sales total today</span><strong>₱{{ number_format((float) $salesTotalToday, 2) }}</strong></div>
        <div><span>Sales in register</span><strong>{{ number_format($sales->total()) }}</strong></div>
    </section>

    <section class="panel inventory-panel">
        <form class="inventory-filters" method="GET" action="{{ route('sales.index') }}">
            <label class="search-control">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search sale number or customer">
            </label>
            <button class="button button-secondary" type="submit">Search sales</button>
            @if ($search !== '')
                <a class="filter-reset" href="{{ route('sales.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr><th>Sale</th><th>Customer</th><th>Cashier</th><th>Payment</th><th>Total</th><th>Status</th><th>Completed</th></tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td><a class="table-action" href="{{ route('sales.show', $sale) }}">{{ $sale->sale_number }}</a></td>
                            <td>{{ $sale->customer?->name ?? 'Walk-in customer' }}</td>
                            <td>{{ $sale->cashier->name }}</td>
                            <td>{{ str($sale->payment_status)->replace('_', ' ')->title() }}</td>
                            <td>₱{{ number_format((float) $sale->total, 2) }}</td>
                            <td><span class="status-badge {{ $sale->status === 'completed' ? 'status-active' : 'status-inactive' }}">{{ str($sale->status)->title() }}</span></td>
                            <td>{{ $sale->completed_at?->format('M j, Y g:i A') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="7">No sales recorded yet. Start a checkout to create the first sale.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <nav class="pagination-wrap" aria-label="Sales pages">
                @if ($sales->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $sales->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $sales->currentPage() }} of {{ $sales->lastPage() }}</span>
                @if ($sales->hasMorePages())
                    <a class="page-button" href="{{ $sales->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
