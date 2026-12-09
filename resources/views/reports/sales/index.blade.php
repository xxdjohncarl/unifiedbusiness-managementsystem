@extends('layouts.app')

@section('title', 'Sales report')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">BUSINESS REPORTS</p>
            <h1>Sales report</h1>
            <p>Review completed sales, payment activity, and product performance.</p>
        </div>
    </section>

    <section class="panel sales-report-filter-panel">
        <form class="sales-report-filter-form" method="GET" action="{{ route('reports.sales') }}">
            <div class="sales-report-filter-copy">
                <span class="panel-kicker">REPORT PERIOD</span>
                <h2>Select dates</h2>
                <p>Choose a date range to refresh the report totals.</p>
            </div>
            <div class="sales-report-filter-fields">
                <label>From
                    <input type="date" name="from" value="{{ old('from', $from) }}" required>
                </label>
                <label>To
                    <input type="date" name="to" value="{{ old('to', $to) }}" required>
                </label>
                <button class="button button-primary" type="submit">Apply dates</button>
            </div>
        </form>
    </section>

    <section class="sales-report-summary" aria-label="Sales summary">
        <article>
            <span class="sales-report-stat-label">COMPLETED SALES</span>
            <strong>{{ number_format($saleCount) }}</strong>
            <small>For the selected period</small>
        </article>
        <article>
            <span class="sales-report-stat-label">SALES TOTAL</span>
            <strong>₱{{ number_format((float) $salesTotal, 2) }}</strong>
            <small>Completed transactions only</small>
        </article>
        <article>
            <span class="sales-report-stat-label">AVERAGE SALE</span>
            <strong>₱{{ number_format((float) $averageSale, 2) }}</strong>
            <small>Per completed transaction</small>
        </article>
    </section>

    <div class="sales-report-grid">
        <section class="panel sales-report-panel">
            <div class="sales-report-panel-heading">
                <div>
                    <span class="panel-kicker">TREND</span>
                    <h2>Daily sales</h2>
                    <p>{{ \Carbon\CarbonImmutable::parse($from)->format('M j, Y') }} – {{ \Carbon\CarbonImmutable::parse($to)->format('M j, Y') }}</p>
                </div>
                <span class="sales-report-range">{{ number_format($dailySales->count()) }} days</span>
            </div>
            <div class="table-scroll">
                <table class="data-table sales-report-table">
                    <thead><tr><th>Date</th><th>Completed sales</th><th>Sales total</th></tr></thead>
                    <tbody>
                        @forelse ($dailySales as $day)
                            <tr>
                                <td>{{ \Carbon\CarbonImmutable::parse($day->sale_date)->format('M j, Y') }}</td>
                                <td>{{ number_format($day->sale_count) }}</td>
                                <td><strong>₱{{ number_format((float) $day->sales_total, 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td class="table-empty" colspan="3">No completed sales for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel sales-report-panel">
            <div class="sales-report-panel-heading">
                <div>
                    <span class="panel-kicker">COLLECTIONS</span>
                    <h2>Payments by method</h2>
                    <p>Completed payments attached to sales in this period.</p>
                </div>
                <span class="sales-report-range">{{ number_format($paymentBreakdown->sum('payment_count')) }} payments</span>
            </div>
            <div class="table-scroll">
                <table class="data-table sales-report-table">
                    <thead><tr><th>Method</th><th>Payments</th><th>Amount</th></tr></thead>
                    <tbody>
                        @forelse ($paymentBreakdown as $payment)
                            <tr>
                                <td>{{ str($payment->method)->replace('_', ' ')->title() }}</td>
                                <td>{{ number_format($payment->payment_count) }}</td>
                                <td><strong>₱{{ number_format((float) $payment->payment_total, 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td class="table-empty" colspan="3">No completed payments for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel sales-report-panel sales-report-products">
            <div class="sales-report-panel-heading">
                <div>
                    <span class="panel-kicker">PRODUCT PERFORMANCE</span>
                    <h2>Top products sold</h2>
                    <p>Ranked by quantity from completed product sales.</p>
                </div>
                <span class="sales-report-range">Top {{ number_format($topProducts->count()) }}</span>
            </div>
            <div class="table-scroll">
                <table class="data-table sales-report-table">
                    <thead><tr><th>Product</th><th>Quantity sold</th><th>Sales total</th></tr></thead>
                    <tbody>
                        @forelse ($topProducts as $product)
                            <tr>
                                <td><strong>{{ $product->description }}</strong></td>
                                <td>{{ number_format((float) $product->quantity_sold, 3) }}</td>
                                <td><strong>₱{{ number_format((float) $product->sales_total, 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td class="table-empty" colspan="3">No product sales for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
