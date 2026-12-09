@extends('layouts.app')

@section('title', 'Purchasing')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">SUPPLY &amp; RECEIVING</p>
            <h1>Purchase orders</h1>
            <p>Track supplier orders and inventory receipts.</p>
        </div>
        <div class="page-heading-actions">
            @if (auth()->user()->hasPermission('purchasing.manage'))
                <a class="button button-secondary" href="{{ route('purchasing.suppliers.index') }}">Suppliers</a>
                <a class="button button-primary" href="{{ route('purchasing.orders.create') }}">＋ New order</a>
            @endif
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="inventory-stats">
        <div><span>Open orders</span><strong>{{ number_format($openOrderCount) }}</strong></div>
        <div><span>Value received</span><strong>₱{{ number_format((float) $receivedValue, 2) }}</strong></div>
        <div><span>Orders in view</span><strong>{{ number_format($orders->total()) }}</strong></div>
    </section>

    <section class="panel inventory-panel">
        <form class="inventory-filters" method="GET" action="{{ route('purchasing.orders.index') }}">
            <label class="search-control">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search order number or supplier">
            </label>
            <select name="status" aria-label="Filter by purchase order status">
                @foreach (['all' => 'All statuses', 'ordered' => 'Ordered', 'partially_received' => 'Partially received', 'received' => 'Received'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="button button-secondary" type="submit">Apply</button>
            @if ($search !== '' || $status !== 'all')
                <a class="filter-reset" href="{{ route('purchasing.orders.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Purchase order</th><th>Supplier</th><th>Ordered</th><th>Expected</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><strong>{{ $order->order_number }}</strong></td>
                            <td>{{ $order->supplier->name }}</td>
                            <td>{{ $order->ordered_at?->format('M j, Y') ?? '—' }}</td>
                            <td>{{ $order->expected_at?->format('M j, Y') ?? '—' }}</td>
                            <td>₱{{ number_format((float) $order->total, 2) }}</td>
                            <td><span class="status-badge {{ $order->status === 'received' ? 'status-active' : 'status-inactive' }}">{{ str($order->status)->replace('_', ' ')->title() }}</span></td>
                            <td><a class="table-action" href="{{ route('purchasing.orders.show', $order) }}">View / receive</a></td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="7">No purchase orders match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <nav class="pagination-wrap" aria-label="Purchase order pages">
                @if ($orders->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $orders->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>
                @if ($orders->hasMorePages())
                    <a class="page-button" href="{{ $orders->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
