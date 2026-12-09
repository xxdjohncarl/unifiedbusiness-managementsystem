@extends('layouts.app')

@section('title', 'Leave')

@section('content')
    <div class="leave-page">
    <section class="page-heading">
        <div>
            <p class="eyebrow">PEOPLE &amp; ORGANIZATION</p>
            <h1>Leave management</h1>
            <p>Requests are counted against configured work schedules and company holidays.</p>
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Leave update could not be completed.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($canRequest && $employee)
        <section class="panel form-panel leave-request-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">EMPLOYEE REQUEST</span><h2>Request leave</h2></div>
            </div>
            @if ($leaveTypes->isEmpty())
                <p class="panel-footnote">HR must create an active leave type and configure your balance before you can request leave.</p>
            @else
                <p class="panel-footnote">Requests can span up to 366 calendar days and are blocked if no configured workdays or enough balance covers the dates.</p>
                <form method="POST" action="{{ route('leave.requests.store') }}" class="product-form">
                    @csrf
                    <div class="form-grid">
                        <label>Leave type
                            <select name="leave_type_id" required>
                                <option value="">Choose a type</option>
                                @foreach ($leaveTypes as $leaveType)
                                    <option value="{{ $leaveType->id }}" @selected((string) old('leave_type_id') === (string) $leaveType->id)>{{ $leaveType->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Start date<input type="date" name="starts_on" value="{{ old('starts_on') }}" required></label>
                        <label>End date<input type="date" name="ends_on" value="{{ old('ends_on') }}" required></label>
                    </div>
                    <label class="full-field">Reason<textarea name="reason" rows="3" maxlength="2000" required>{{ old('reason') }}</textarea></label>
                    <button class="button button-primary" type="submit">Submit to manager</button>
                </form>
            @endif
        </section>
    @endif

    <section class="panel leave-balance-panel">
        <div class="panel-heading">
            <div><span class="panel-kicker">{{ now()->year }} BALANCES</span><h2>{{ $canManage ? 'Employee leave balances' : 'My leave balances' }}</h2></div>
        </div>
        <div class="table-scroll">
            <table class="data-table leave-balance-table">
                <thead><tr>@if ($canManage)<th>Employee</th>@endif<th>Leave type</th><th>Allocated</th><th>Used</th><th>Available</th></tr></thead>
                <tbody>
                    @forelse ($balances as $balance)
                        <tr>
                            @if ($canManage)<td><strong>{{ $balance->employee->first_name }} {{ $balance->employee->last_name }}</strong><small>{{ $balance->employee->employee_number }}</small></td>@endif
                            <td>{{ $balance->leaveType->name }}</td>
                            <td>{{ number_format((float) $balance->allocated_days, 2) }}</td>
                            <td>{{ number_format((float) $balance->used_days, 2) }}</td>
                            <td><span class="leave-days-available">{{ number_format(max(0, (float) $balance->allocated_days - (float) $balance->used_days), 2) }} days</span></td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="{{ $canManage ? 5 : 4 }}">No leave balances are configured for {{ now()->year }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel leave-requests-panel">
        <div class="panel-heading">
            <div><span class="panel-kicker">REQUEST HISTORY</span><h2>{{ $canManage ? 'Leave requests' : ($canReviewManager ? 'Team leave requests' : 'My requests') }}</h2></div>
        </div>
        <div class="table-scroll">
            <table class="data-table leave-request-table">
                <thead><tr>@if ($canManage || $canReviewManager)<th>Employee</th>@endif<th>Leave</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th><th>Review</th></tr></thead>
                <tbody>
                    @forelse ($requests as $leaveRequest)
                        <tr>
                            @if ($canManage || $canReviewManager)
                                <td><strong>{{ $leaveRequest->employee->first_name }} {{ $leaveRequest->employee->last_name }}</strong><small>{{ $leaveRequest->employee->employee_number }}</small></td>
                            @endif
                            <td>{{ $leaveRequest->leaveType->name }}</td>
                            <td>{{ $leaveRequest->starts_on->format('M j, Y') }} – {{ $leaveRequest->ends_on->format('M j, Y') }}</td>
                            <td>{{ number_format((float) $leaveRequest->requested_days, 2) }}</td>
                            <td class="leave-reason-cell">{{ $leaveRequest->reason }}</td>
                            <td>
                                <span @class([
                                    'status-badge',
                                    'leave-status-approved' => $leaveRequest->status === 'approved',
                                    'leave-status-pending' => in_array($leaveRequest->status, ['pending', 'pending_manager', 'pending_hr'], true),
                                    'leave-status-rejected' => $leaveRequest->status === 'rejected',
                                    'leave-status-cancelled' => $leaveRequest->status === 'cancelled',
                                ])>{{ str($leaveRequest->status)->replace('_', ' ')->title() }}</span>
                            </td>
                            <td>
                                <div class="leave-review-actions">
                                @if (in_array($leaveRequest->status, ['pending', 'pending_manager'], true) && $leaveRequest->employee->manager_user_id === auth()->id())
                                    <form method="POST" action="{{ route('leave.requests.manager-review', $leaveRequest) }}" class="leave-review-form">
                                        @csrf
                                        <input type="hidden" name="decision" value="approve">
                                        <input type="text" name="review_notes" maxlength="1000" placeholder="Optional note" aria-label="Manager review note">
                                        <button class="button button-secondary leave-approve-button" type="submit">Approve to HR</button>
                                    </form>
                                    <form method="POST" action="{{ route('leave.requests.manager-review', $leaveRequest) }}" class="leave-review-form">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <input type="text" name="review_notes" maxlength="1000" placeholder="Reason required" aria-label="Manager rejection reason" required>
                                        <button class="button button-secondary leave-reject-button" type="submit">Reject</button>
                                    </form>
                                @elseif ($leaveRequest->status === 'pending_hr' && $canManage)
                                    <form method="POST" action="{{ route('leave.requests.hr-review', $leaveRequest) }}" class="leave-review-form">
                                        @csrf
                                        <input type="hidden" name="decision" value="approve">
                                        <input type="text" name="review_notes" maxlength="1000" placeholder="Optional note" aria-label="HR review note">
                                        <button class="button button-secondary leave-approve-button" type="submit">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('leave.requests.hr-review', $leaveRequest) }}" class="leave-review-form">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <input type="text" name="review_notes" maxlength="1000" placeholder="Reason required" aria-label="HR rejection reason" required>
                                        <button class="button button-secondary leave-reject-button" type="submit">Reject</button>
                                    </form>
                                @elseif ($employee && $leaveRequest->employee_id === $employee->id && in_array($leaveRequest->status, ['pending_manager', 'pending_hr'], true))
                                    <form method="POST" action="{{ route('leave.requests.cancel', $leaveRequest) }}">
                                        @csrf
                                        <button class="button button-secondary" type="submit">Cancel request</button>
                                    </form>
                                @else
                                    <span class="muted">
                                        @if ($leaveRequest->managerReviewer)
                                            Manager: {{ $leaveRequest->managerReviewer->name }}
                                        @elseif ($leaveRequest->hrReviewer)
                                            HR: {{ $leaveRequest->hrReviewer->name }}
                                        @else
                                            —
                                        @endif
                                    </span>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="{{ ($canManage || $canReviewManager) ? 7 : 6 }}">No leave requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <nav class="pagination-wrap" aria-label="Leave request pages">
                @if ($requests->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $requests->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $requests->currentPage() }} of {{ $requests->lastPage() }}</span>
                @if ($requests->hasMorePages())
                    <a class="page-button" href="{{ $requests->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>

    @if ($canManage)
        <section class="panel leave-policy-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">COMPANY POLICY</span><h2>Leave types</h2></div>
            </div>
            <p class="panel-footnote">No sick, vacation, or paid entitlements are preloaded. Reference days do not allocate balances; configure each employee’s balance explicitly.</p>
            <form method="POST" action="{{ route('leave.types.store') }}" class="product-form">
                @csrf
                <div class="form-grid">
                    <label>Code<input name="code" maxlength="40" required></label>
                    <label>Name<input name="name" maxlength="255" required></label>
                    <label>Reference days per year<input type="number" name="days_per_year" min="0" step="0.01" value="0" required></label>
                    <label>Paid leave?
                        <select name="is_paid" required><option value="0">No</option><option value="1">Yes</option></select>
                    </label>
                </div>
                <button class="button button-primary" type="submit">Add leave type</button>
            </form>
            <div class="table-scroll">
                <table class="data-table leave-type-table">
                    <thead><tr><th>Type</th><th>Reference days</th><th>Paid</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse ($allLeaveTypes as $leaveType)
                            <tr>
                                <td><strong>{{ $leaveType->name }}</strong><small>{{ $leaveType->code }}</small></td>
                                <td>{{ number_format((float) $leaveType->days_per_year, 2) }}</td>
                                <td><span class="leave-policy-badge">{{ $leaveType->is_paid ? 'Paid' : 'Unpaid' }}</span></td>
                                <td><span class="status-badge {{ $leaveType->is_active ? 'status-active' : 'status-inactive' }}">{{ $leaveType->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td>
                                    <details class="leave-type-editor">
                                        <summary>Edit</summary>
                                        <form method="POST" action="{{ route('leave.types.update', $leaveType) }}" class="product-form leave-type-edit-form">
                                            @csrf
                                            @method('PUT')
                                            <div class="form-grid">
                                                <label>Code<input name="code" value="{{ $leaveType->code }}" maxlength="40" required></label>
                                                <label>Name<input name="name" value="{{ $leaveType->name }}" maxlength="255" required></label>
                                                <label>Reference days per year<input type="number" name="days_per_year" min="0" step="0.01" value="{{ $leaveType->days_per_year }}" required></label>
                                                <label>Paid leave?
                                                    <select name="is_paid" required><option value="0" @selected(! $leaveType->is_paid)>No</option><option value="1" @selected($leaveType->is_paid)>Yes</option></select>
                                                </label>
                                                <label>Availability
                                                    <select name="is_active" required><option value="1" @selected($leaveType->is_active)>Active</option><option value="0" @selected(! $leaveType->is_active)>Inactive</option></select>
                                                </label>
                                            </div>
                                            <button class="button button-secondary" type="submit">Save type</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="table-empty" colspan="5">No leave types configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="leave-settings-grid">
        <section class="panel leave-settings-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">EMPLOYEE ALLOCATION</span><h2>Configure leave balance</h2></div>
            </div>
            <form method="POST" action="{{ route('leave.balances.store') }}" class="product-form">
                @csrf
                <div class="form-grid">
                    <label>Employee
                        <select name="employee_id" required>
                            <option value="">Choose employee</option>
                            @foreach ($employees as $employeeOption)
                                <option value="{{ $employeeOption->id }}">{{ $employeeOption->first_name }} {{ $employeeOption->last_name }} · {{ $employeeOption->employee_number }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Leave type
                        <select name="leave_type_id" required>
                            <option value="">Choose type</option>
                            @foreach ($leaveTypes as $leaveType)
                                <option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Year<input type="number" name="year" min="2000" max="9999" value="{{ now()->year }}" required></label>
                    <label>Allocated days<input type="number" name="allocated_days" min="0" step="0.01" value="0" required></label>
                </div>
                <button class="button button-primary" type="submit">Save balance</button>
            </form>
        </section>

        <section class="panel leave-settings-panel">
            <div class="panel-heading">
            <div><span class="panel-kicker">COMPANY CALENDAR</span><h2>Public holidays</h2></div>
            </div>
            <p class="panel-footnote">Configured holiday dates are not charged against leave balances.</p>
            <form method="POST" action="{{ route('leave.holidays.store') }}" class="product-form">
                @csrf
                <div class="form-grid">
                    <label>Holiday date<input type="date" name="holiday_date" required></label>
                    <label>Holiday name<input name="name" maxlength="160" required></label>
                </div>
                <button class="button button-secondary" type="submit">Add holiday</button>
            </form>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Holiday</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($holidays as $holiday)
                            <tr>
                                <td>{{ $holiday->holiday_date->format('M j, Y') }}</td>
                                <td>{{ $holiday->name }}</td>
                                <td>
                                    <form method="POST" action="{{ route('leave.holidays.destroy', $holiday) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-secondary leave-remove-button" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="table-empty" colspan="3">No holidays configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        </div>
    @endif
    </div>
@endsection
