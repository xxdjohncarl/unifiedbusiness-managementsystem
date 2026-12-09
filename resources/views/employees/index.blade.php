@extends('layouts.app')

@section('title', 'Employees')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">PEOPLE &amp; ORGANIZATION</p>
            <h1>Employees</h1>
            <p>Maintain staff profiles and department assignments.</p>
        </div>
        @if (auth()->user()->hasPermission('employees.manage'))
            <a class="button button-primary" href="{{ route('employees.create') }}">＋ Add employee</a>
        @endif
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="inventory-stats">
        <div><span>Total employees</span><strong>{{ number_format($employees->total()) }}</strong></div>
        <div><span>Active staff</span><strong>{{ number_format($activeCount) }}</strong></div>
        <div><span>On leave</span><strong>{{ number_format($leaveCount) }}</strong></div>
    </section>

    <section class="panel inventory-panel">
        <form class="inventory-filters" method="GET" action="{{ route('employees.index') }}">
            <label class="search-control">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search name, employee ID, or email">
            </label>
            <select name="department" aria-label="Filter by department">
                <option value="">All departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) $departmentId === (string) $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter by employment status">
                @foreach (['all' => 'All statuses', 'active' => 'Active', 'on_leave' => 'On leave', 'terminated' => 'Terminated'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="button button-secondary" type="submit">Apply</button>
            @if ($search !== '' || $status !== 'all' || $departmentId !== '')
                <a class="filter-reset" href="{{ route('employees.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee</th><th>Department</th><th>Position</th><th>Contact</th><th>Status</th>
                        @if ($canViewSalary)<th>Basic salary</th>@endif
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td><strong>{{ $employee->first_name }} {{ $employee->last_name }}</strong><small>{{ $employee->employee_number }}</small></td>
                            <td>{{ $employee->department?->name ?? 'Unassigned' }}</td>
                            <td>{{ $employee->position?->title ?? 'Unassigned' }}</td>
                            <td>{{ $employee->email ?: '—' }}<small>{{ $employee->phone ?: 'No phone' }}</small></td>
                            <td><span class="status-badge {{ $employee->status === 'active' ? 'status-active' : 'status-inactive' }}">{{ str($employee->status)->replace('_', ' ')->title() }}</span></td>
                            @if ($canViewSalary)<td>₱{{ number_format((float) $employee->basic_salary, 2) }}</td>@endif
                            <td>
                                @if (auth()->user()->hasPermission('employees.manage'))
                                    <a class="table-action" href="{{ route('employees.edit', $employee) }}">Manage</a>
                                @else
                                    <span class="muted">View only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="{{ $canViewSalary ? 7 : 6 }}">No employee profiles match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($employees->hasPages())
            <nav class="pagination-wrap" aria-label="Employee pages">
                @if ($employees->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $employees->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $employees->currentPage() }} of {{ $employees->lastPage() }}</span>
                @if ($employees->hasMorePages())
                    <a class="page-button" href="{{ $employees->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
