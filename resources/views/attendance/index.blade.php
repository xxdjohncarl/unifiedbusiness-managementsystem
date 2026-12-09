@extends('layouts.app')

@section('title', 'Attendance')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">HR &amp; ATTENDANCE</p>
            <h1>Attendance register</h1>
            <p>Review and record daily attendance by employee.</p>
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Attendance could not be saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="attendance-summary">
        <div><span>Present / late</span><strong>{{ number_format($presentCount) }}</strong></div>
        <div><span>On leave</span><strong>{{ number_format($leaveCount) }}</strong></div>
        <div><span>Absent</span><strong>{{ number_format($absentCount) }}</strong></div>
    </section>

    <section class="panel inventory-panel">
        <form class="inventory-filters" method="GET" action="{{ route('attendance.index') }}">
            <label class="attendance-date">Attendance date<input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}"></label>
            <label class="search-control">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search employee name or ID">
            </label>
            <button class="button button-secondary" type="submit">Show day</button>
        </form>

        <div class="table-scroll">
            <table class="data-table attendance-table">
                <thead>
                    <tr><th>Employee</th><th>Time in</th><th>Time out</th><th>Break (min)</th><th>Late (min)</th><th>Overtime (min)</th><th>Status</th><th>Notes</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        @php($record = $employee->attendance->first())
                        @php($formId = 'attendance-'.$employee->id)
                        <tr>
                            <td>
                                @if ($canManageAttendance)
                                    <form id="{{ $formId }}" method="POST" action="{{ route('attendance.store') }}">
                                        @csrf
                                        <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                                        <input type="hidden" name="attendance_date" value="{{ $date }}">
                                    </form>
                                @endif
                                <strong>{{ $employee->first_name }} {{ $employee->last_name }}</strong>
                                <small>{{ $employee->employee_number }} · {{ $employee->department?->name ?? 'Unassigned' }}</small>
                            </td>
                            <td>@if ($canManageAttendance)<input form="{{ $formId }}" type="time" name="time_in" value="{{ $record?->time_in?->format('H:i') }}" aria-label="Time in for {{ $employee->first_name }}">@else{{ $record?->time_in?->format('h:i A') ?? '—' }}@endif</td>
                            <td>@if ($canManageAttendance)<input form="{{ $formId }}" type="time" name="time_out" value="{{ $record?->time_out?->format('H:i') }}" aria-label="Time out for {{ $employee->first_name }}">@else{{ $record?->time_out?->format('h:i A') ?? '—' }}@endif</td>
                            <td>@if ($canManageAttendance)<input form="{{ $formId }}" type="number" name="break_minutes" min="0" max="1440" value="{{ $record?->break_minutes ?? 0 }}" aria-label="Break minutes for {{ $employee->first_name }}">@else{{ $record?->break_minutes ?? 0 }}@endif</td>
                            <td>@if ($canManageAttendance)<input form="{{ $formId }}" type="number" name="late_minutes" min="0" max="1440" value="{{ $record?->late_minutes ?? 0 }}" aria-label="Late minutes for {{ $employee->first_name }}">@else{{ $record?->late_minutes ?? 0 }}@endif</td>
                            <td>@if ($canManageAttendance)<input form="{{ $formId }}" type="number" name="overtime_minutes" min="0" max="1440" value="{{ $record?->overtime_minutes ?? 0 }}" aria-label="Overtime minutes for {{ $employee->first_name }}">@else{{ $record?->overtime_minutes ?? 0 }}@endif</td>
                            <td>
                                @if ($canManageAttendance)
                                    <select form="{{ $formId }}" name="status" aria-label="Status for {{ $employee->first_name }}" required>
                                        @foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'on_leave' => 'On leave'] as $value => $label)
                                            <option value="{{ $value }}" @selected(($record?->status ?? 'present') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ str($record?->status ?? 'unrecorded')->replace('_', ' ')->title() }}
                                @endif
                            </td>
                            <td>@if ($canManageAttendance)<input form="{{ $formId }}" type="text" name="notes" value="{{ $record?->notes }}" maxlength="1000" placeholder="Notes" aria-label="Notes for {{ $employee->first_name }}">@else{{ $record?->notes ?? '—' }}@endif</td>
                            <td>@if ($canManageAttendance)<button class="table-action" form="{{ $formId }}" type="submit">{{ $record ? 'Update' : 'Save' }}</button>@else—@endif</td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="9">No active employee profiles found for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <nav class="pagination-wrap" aria-label="Attendance pages">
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
