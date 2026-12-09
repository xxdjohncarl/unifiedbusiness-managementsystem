@extends('layouts.app')

@section('title', 'Purchase order')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">SUPPLY &amp; RECEIVING</p>
            <h1>{{ $purchaseOrder->order_number }}</h1>
            <p>{{ $purchaseOrder->supplier->name }} · Ordered {{ $purchaseOrder->ordered_at?->format('M j, Y') }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('purchasing.orders.index') }}">Back to orders</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Receipt could not be saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="inventory-stats">
        <div><span>Supplier</span><strong>{{ $purchaseOrder->supplier->name }}</strong></div>
        <div><span>Order total</span><strong>₱{{ number_format((float) $purchaseOrder->total, 2) }}</strong></div>
        <div><span>Status</span><strong>{{ str($purchaseOrder->status)->replace('_', ' ')->title() }}</strong></div>
    </section>

    <section class="panel inventory-panel purchase-order-panel">
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Product</th><th>Ordered</th><th>Received</th><th>Remaining</th><th>Unit cost</th><th>Line total</th></tr></thead>
                <tbody>
                    @foreach ($purchaseOrder->items as $item)
                        <tr>
                            <td><strong>{{ $item->product->name }}</strong><small>{{ $item->product->sku }}</small></td>
                            <td>{{ number_format((float) $item->quantity_ordered, 3) }}</td>
                            <td>{{ number_format((float) $item->quantity_received, 3) }}</td>
                            <td>{{ number_format(max(0, (float) $item->quantity_ordered - (float) $item->quantity_received), 3) }}</td>
                            <td>₱{{ number_format((float) $item->unit_cost, 2) }}</td>
                            <td>₱{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th colspan="5">Order total</th><th>₱{{ number_format((float) $purchaseOrder->total, 2) }}</th></tr></tfoot>
            </table>
        </div>
    </section>

    @if ($purchaseOrder->receipts->isNotEmpty())
        <section class="panel receipt-history">
            <div class="panel-heading"><div><h2>Receipts</h2><p>Goods received against this order.</p></div></div>
            @foreach ($purchaseOrder->receipts as $receipt)
                <div class="receipt-history-row">
                    <strong>{{ $receipt->receipt_number }}</strong>
                    <span>{{ $receipt->received_at->format('M j, Y g:i A') }}</span>
                    <span>{{ $receipt->items->sum('quantity') }} units</span>
                </div>
            @endforeach
        </section>
    @endif

    @if (auth()->user()->hasPermission('purchasing.receive') && in_array($purchaseOrder->status, ['ordered', 'partially_received'], true))
        <form method="POST" action="{{ route('purchasing.orders.receipts.store', $purchaseOrder) }}" class="panel receiving-panel">
            @csrf
            <div class="panel-heading"><div><h2>Receive goods</h2><p>Enter the quantity delivered for each order line; partial receipts are supported.</p></div></div>
            <div class="table-scroll">
                <table class="data-table receiving-table">
                    <thead><tr><th>Product</th><th>Remaining</th><th>Receive now</th></tr></thead>
                    <tbody>
                        @foreach ($purchaseOrder->items as $item)
                            @php($remaining = max(0, (float) $item->quantity_ordered - (float) $item->quantity_received))
                            <tr>
                                <td>{{ $item->product->name }}</td>
                                <td>{{ number_format($remaining, 3) }}</td>
                                <td><input type="number" name="received[{{ $item->id }}]" min="0" max="{{ number_format($remaining, 3, '.', '') }}" step="0.001" value="0" aria-label="Quantity received for {{ $item->product->name }}"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <label class="form-field receiving-notes"><span>Receipt notes <small>Optional</small></span><textarea name="notes" rows="3" maxlength="2000"></textarea></label>
            <button class="button button-primary" type="submit">Record receipt</button>
        </form>
    @endif
@endsection
