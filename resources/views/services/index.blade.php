@extends('layouts.app')

@section('title', 'Service jobs')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">REPAIR &amp; TECHNICAL SERVICE</p>
            <h1>Service jobs</h1>
            <p>Track customer devices from intake through repair completion.</p>
        </div>
        @if (auth()->user()->hasPermission('services.create'))
            <a class="button button-primary" href="{{ route('services.create') }}">＋ New job</a>
        @endif
    </section>

    <section class="inventory-stats">
        <div><span>Open jobs</span><strong>{{ number_format($openJobCount) }}</strong></div>
        <div><span>Completed jobs</span><strong>{{ number_format($completedJobCount) }}</strong></div>
        <div><span>Jobs in view</span><strong>{{ number_format($jobs->total()) }}</strong></div>
    </section>

    <section class="panel inventory-panel">
        <form class="inventory-filters" method="GET" action="{{ route('services.index') }}">
            <label class="search-control"><span aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $search }}" placeholder="Search job, customer, device, or serial"></label>
            <select name="status" aria-label="Filter by service job status">
                @foreach (['all' => 'All statuses', 'pending' => 'Pending', 'diagnosed' => 'Diagnosed', 'in_progress' => 'In progress', 'waiting_for_parts' => 'Waiting for parts', 'completed' => 'Completed', 'released' => 'Released', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="button button-secondary" type="submit">Apply</button>
        </form>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Job</th><th>Customer</th><th>Device</th><th>Technician</th><th>Expected</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($jobs as $job)
                        <tr>
                            <td><strong>{{ $job->job_number }}</strong><small>₱{{ number_format((float) $job->service_price, 2) }}</small></td>
                            <td>{{ $job->customer->name }}</td>
                            <td>{{ $job->device_brand }} {{ $job->device_model }}<small>{{ $job->device_type }} · {{ $job->serial_number ?: 'No serial' }}</small></td>
                            <td>{{ $job->assignments->first()?->employee?->fullName() ?? $job->assignments->first()?->technician?->name ?? 'Unassigned' }}</td>
                            <td>{{ $job->expected_completion_at?->format('M j, Y') ?? '—' }}</td>
                            <td><span class="status-badge {{ in_array($job->status, ['completed', 'released']) ? 'status-active' : 'status-inactive' }}">{{ str($job->status)->replace('_', ' ')->title() }}</span></td>
                            <td><a class="table-action" href="{{ route('services.show', $job) }}">Open job</a></td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="7">No service jobs match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($jobs->hasPages())
            <nav class="pagination-wrap" aria-label="Service job pages">
                @if ($jobs->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $jobs->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $jobs->currentPage() }} of {{ $jobs->lastPage() }}</span>
                @if ($jobs->hasMorePages())
                    <a class="page-button" href="{{ $jobs->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
