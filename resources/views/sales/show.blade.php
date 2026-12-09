@extends('layouts.app')

@section('title', 'Sale receipt')

@section('content')
    <section class="page-heading no-print">
        <div>
            <p class="eyebrow">POINT OF SALE</p>
            <h1>Sale receipt</h1>
            <p>{{ $sale->sale_number }} · {{ $sale->completed_at?->format('M j, Y g:i A') }}</p>
        </div>
        <div class="page-heading-actions">
            <button class="button button-secondary" type="button" onclick="window.print()">Print receipt</button>
            <a class="button button-primary" href="{{ route('sales.create') }}">＋ New sale</a>
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success no-print" role="status">{{ session('status') }}</div>
    @endif

    <section class="panel receipt-panel">
        <div class="receipt-heading">
            <p class="eyebrow">{{ $companyProfile['company_name'] }}</p>
            @if ($companyProfile['address'] !== '')
                <p class="receipt-business-details">{{ $companyProfile['address'] }}</p>
            @endif
            @if ($companyProfile['contact_phone'] !== '' || $companyProfile['contact_email'] !== '')
                <p class="receipt-business-details">{{ $companyProfile['contact_phone'] }}@if ($companyProfile['contact_phone'] !== '' && $companyProfile['contact_email'] !== '') · @endif{{ $companyProfile['contact_email'] }}</p>
            @endif
            <h2>Sales receipt</h2>
            <p>{{ $sale->sale_number }}</p>
        </div>
        <div class="receipt-meta">
            <div><span>Customer</span><strong>{{ $sale->customer?->name ?? 'Walk-in customer' }}</strong></div>
            <div><span>Cashier</span><strong>{{ $sale->cashier->name }}</strong></div>
            <div><span>Date</span><strong>{{ $sale->completed_at?->format('M j, Y g:i A') }}</strong></div>
            <div><span>Payment</span><strong>{{ str($sale->payments->first()?->method ?? 'unpaid')->replace('_', ' ')->title() }}</strong></div>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Item</th><th>Quantity</th><th>Unit price</th><th>Line total</th></tr></thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td>{{ number_format((float) $item->quantity, 3) }}</td>
                            <td>₱{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td>₱{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="receipt-totals">
            <div><span>{{ (float) $sale->tax_amount > 0 ? 'VATable sales (excl. VAT)' : 'Subtotal' }}</span><strong>₱{{ number_format((float) $sale->subtotal, 2) }}</strong></div>
            <div><span>{{ (float) $sale->tax_amount > 0 ? 'VAT (12% included)' : 'Tax' }}</span><strong>₱{{ number_format((float) $sale->tax_amount, 2) }}</strong></div>
            <div class="receipt-total"><span>{{ (float) $sale->tax_amount > 0 ? 'Total (VAT inclusive)' : 'Total' }}</span><strong>₱{{ number_format((float) $sale->total, 2) }}</strong></div>
            <div><span>Tendered</span><strong>₱{{ number_format((float) $sale->tendered_amount, 2) }}</strong></div>
            <div><span>Change</span><strong>₱{{ number_format((float) $sale->change_amount, 2) }}</strong></div>
        </div>
        @if ((float) $sale->tax_amount > 0)
            <p class="receipt-business-details">Item prices include 12% VAT.</p>
        @endif
        <p class="receipt-footer">{{ $companyProfile['receipt_footer'] }}</p>
    </section>
@endsection
