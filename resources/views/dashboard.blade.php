@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="welcome-banner">
        <div>
            <p class="eyebrow">BUSINESS OVERVIEW · {{ now()->format('l, F j') }}</p>
            <h1>Welcome back, {{ auth()->user()->name }}.</h1>
            <p>Your business activity at a glance. Figures below come from recorded transactions.</p>
        </div>
        <div class="welcome-actions">
            @if (auth()->user()->hasPermission('sales.create'))
                <a class="button button-light" href="{{ route('sales.create') }}">＋ New sale</a>
            @endif
            @if (auth()->user()->hasPermission('services.create'))
                <a class="button button-glass" href="{{ route('services.create') }}">＋ Service job</a>
            @endif
        </div>
    </section>

    <section class="stat-grid" aria-label="Business key figures">
        <article class="stat-card stat-blue">
            <span class="stat-icon">₱</span>
            <div><p>Sales today</p><strong>₱{{ number_format((float) $todaySales, 2) }}</strong><small>Completed transactions</small></div>
            <span class="stat-spark" aria-hidden="true">⌁</span>
        </article>
        <article class="stat-card stat-green">
            <span class="stat-icon">⬡</span>
            <div><p>Active products</p><strong>{{ number_format($totalProducts) }}</strong><small>Catalog items</small></div>
            <span class="stat-spark" aria-hidden="true">⌁</span>
        </article>
        <article class="stat-card stat-orange">
            <span class="stat-icon">!</span>
            <div><p>Low stock items</p><strong>{{ number_format($lowStockCount) }}</strong><small>At or below reorder level</small></div>
            <span class="stat-spark" aria-hidden="true">⌁</span>
        </article>
        <article class="stat-card stat-purple">
            <span class="stat-icon">♙</span>
            <div><p>Active employees</p><strong>{{ number_format($activeEmployees) }}</strong><small>{{ number_format($customerCount) }} registered customers</small></div>
            <span class="stat-spark" aria-hidden="true">⌁</span>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel sales-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">PERFORMANCE</span><h2>Sales activity</h2></div>
                @if (auth()->user()->hasPermission('reports.view'))
                    <a class="panel-link" href="{{ route('reports.sales') }}">View report <span aria-hidden="true">→</span></a>
                @else
                    <span class="panel-period">Last 7 days</span>
                @endif
            </div>
            <div class="chart-summary"><strong>₱{{ number_format((float) collect($weeklySales)->sum('total'), 2) }}</strong><span>Recorded sales</span></div>
            <div class="bar-chart" role="img" aria-label="Daily completed sales for the last seven days">
                @foreach ($weeklySales as $day)
                    @php($height = $maxDailySales > 0 ? (int) round(($day['total'] / $maxDailySales) * 100) : 0)
                    <div class="bar-group" title="{{ $day['date'] }}: ₱{{ number_format($day['total'], 2) }}">
                        <span class="bar-value">{{ $day['total'] > 0 ? number_format($day['total'] / 1000, 1).'k' : '' }}</span>
                        <div class="bar-track"><span class="bar-fill" style="height: {{ $height }}%"></span></div>
                        <span class="bar-label">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <p class="panel-footnote">Only completed sales are included in this seven-day history.</p>
        </article>

        <article class="panel forecast-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">PLANNING · ESTIMATES</span><h2>Predictive statistics</h2></div>
                @if (auth()->user()->hasPermission('reports.view'))
                    <a class="panel-link" href="{{ route('reports.sales') }}">Sales report <span aria-hidden="true">→</span></a>
                @endif
            </div>
            @if ($salesForecast !== null)
                <div class="chart-summary"><strong>₱{{ number_format($salesForecast, 2) }}</strong><span>Projected sales next {{ $salesForecastDays }} days</span></div>
                <p class="panel-footnote">Based on completed sales over the last 28 full days ({{ $salesHistoryDays }} active sales days). This is an estimate, not a guarantee.</p>
            @else
                <div class="empty-state compact">
                    <strong>Sales forecast unavailable</strong>
                    <p>A projection will appear after a completed sale is recorded in the last 28 full days.</p>
                </div>
            @endif

            <div class="panel-heading">
                <div><span class="panel-kicker">SALES + SERVICE USAGE</span><h2>Projected stockouts</h2></div>
                @if (auth()->user()->hasPermission('inventory.view'))
                    <a class="panel-link" href="{{ route('inventory.products.index', ['stock' => 'low']) }}">Inventory <span aria-hidden="true">→</span></a>
                @endif
            </div>
            @forelse ($stockoutForecast as $prediction)
                <div class="list-row">
                    <span class="product-glyph">!</span>
                    <span class="list-main"><strong>{{ $prediction['name'] }}</strong><small>SKU {{ $prediction['sku'] }} · {{ number_format($prediction['stock_on_hand'], 3) }} on hand</small></span>
                    <span class="stock-qty">~{{ $prediction['days_until_stockout'] }}<small>{{ $prediction['days_until_stockout'] === 1 ? 'day' : 'days' }}</small></span>
                </div>
            @empty
                <div class="empty-state compact">
                    <strong>No near-term stockouts predicted</strong>
                    <p>No tracked item is projected to run out in the next {{ $stockoutForecastDays }} days based on recent sales and service usage.</p>
                </div>
            @endforelse
            <p class="panel-footnote">Stock estimates use the last 28 full days of recorded product sales and service-part usage.</p>
        </article>

        <article class="panel stock-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">INVENTORY</span><h2>Low stock watch</h2></div>
                @if (auth()->user()->hasPermission('inventory.view'))
                    <a class="count-pill" href="{{ route('inventory.products.index', ['stock' => 'low']) }}">{{ $lowStockCount }} items <span aria-hidden="true">→</span></a>
                @else
                    <span class="count-pill">{{ $lowStockCount }} items</span>
                @endif
            </div>
            @forelse ($lowStockProducts as $product)
                <div class="list-row">
                    <span class="product-glyph">⬡</span>
                    <span class="list-main"><strong>{{ $product->name }}</strong><small>SKU {{ $product->sku }}</small></span>
                    <span class="stock-qty">{{ number_format((float) $product->stock_on_hand, 0) }}<small>on hand</small></span>
                </div>
            @empty
                <div class="empty-state"><span>✓</span><strong>No low-stock alerts</strong><p>Items at or below reorder level will appear here.</p></div>
            @endforelse
        </article>

        <article class="panel jobs-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">TECHNICAL SERVICES</span><h2>Open service jobs</h2></div>
                @if (auth()->user()->hasPermission('services.view'))
                    <a class="count-pill" href="{{ route('services.index', ['status' => 'all']) }}">{{ $openJobs }} open <span aria-hidden="true">→</span></a>
                @else
                    <span class="count-pill">{{ $openJobs }} open</span>
                @endif
            </div>
            @forelse ($recentJobs as $job)
                <div class="list-row">
                    <span class="job-glyph">⌕</span>
                    <span class="list-main"><strong>{{ $job->job_number }} · {{ $job->customer->name }}</strong><small>{{ $job->device_brand }} {{ $job->device_model }} · {{ str_replace('_', ' ', ucfirst($job->status)) }}</small></span>
                    <span class="job-date">{{ $job->created_at->format('M j') }}</span>
                </div>
            @empty
                <div class="empty-state"><span>⌕</span><strong>No service jobs yet</strong><p>New repair and technical service jobs will show up here.</p></div>
            @endforelse
        </article>

        <article class="panel activity-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">AUDIT TRAIL</span><h2>Recent activity</h2></div>
                <span class="secure-label"><span></span> Secure log</span>
            </div>
            @forelse ($recentActivity as $entry)
                <div class="activity-row">
                    <span class="activity-dot"></span>
                    <div><strong>{{ str($entry->action)->replace('.', ' ')->headline() }}</strong><small>{{ $entry->user?->name ?? 'System' }} · {{ $entry->created_at->diffForHumans() }}</small></div>
                </div>
            @empty
                <div class="empty-state compact"><span>◷</span><strong>Activity will appear here</strong><p>Sign-ins and system changes are recorded for review.</p></div>
            @endforelse
        </article>
    </section>

    <footer class="page-footer"><span>UBMS · Unified Business Management System</span><span>Actual data · Connected modules</span></footer>
@endsection
