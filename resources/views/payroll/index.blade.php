@extends('layouts.app')

@section('title', 'Payroll')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">HUMAN RESOURCES · PAYROLL</p>
            <h1>Payroll</h1>
            <p>Semi-monthly payroll, cash advances, and actual payroll analytics.</p>
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Please review the payroll information.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form class="payroll-year-filter" method="GET" action="{{ route('payroll.index') }}">
        <label for="payroll-year">Analytics year</label>
        <select id="payroll-year" name="year">
            @for ($optionYear = now()->year; $optionYear >= now()->year - 5; $optionYear--)
                <option value="{{ $optionYear }}" @selected($year === $optionYear)>{{ $optionYear }}</option>
            @endfor
        </select>
        <button class="button button-secondary" type="submit">View analytics</button>
    </form>

    <section class="payroll-stats" aria-label="Payroll analytics for {{ $year }}">
        <article><span>Gross payroll · {{ $year }}</span><strong>₱{{ number_format((float) $analytics->gross_total, 2) }}</strong></article>
        <article><span>Total deductions</span><strong>₱{{ number_format((float) $analytics->deductions_total, 2) }}</strong></article>
        <article><span>Net payroll</span><strong>₱{{ number_format((float) $analytics->net_total, 2) }}</strong></article>
        <article><span>Employer contributions</span><strong>₱{{ number_format((float) $analytics->employer_contributions_total, 2) }}</strong></article>
        <article><span>Net paid</span><strong>₱{{ number_format((float) $analytics->paid_total, 2) }}</strong><small>{{ number_format((int) $analytics->paid_count) }} paid · {{ number_format((int) $analytics->unpaid_count) }} unpaid</small></article>
        <article><span>Outstanding cash advances</span><strong>₱{{ number_format((float) $outstandingAdvances, 2) }}</strong></article>
    </section>

    @if ($canManage)
        <section class="payroll-admin-grid">
            <article class="panel payroll-tool-panel">
                <div class="panel-heading">
                    <div><span class="panel-kicker">SEMI-MONTHLY</span><h2>Create payroll period</h2></div>
                </div>
                <p class="muted-copy">Basic salary is split into two cutoffs. The second cutoff receives any rounding cent so both add up to the monthly salary.</p>
                <form method="POST" action="{{ route('payroll.periods.store') }}" class="payroll-form">
                    @csrf
                    <div class="payroll-form-grid">
                        <label>Period starts<input type="date" name="starts_on" value="{{ old('starts_on', now()->day <= 15 ? now()->copy()->startOfMonth()->toDateString() : now()->copy()->day(16)->toDateString()) }}" required></label>
                        <label>Period ends<input type="date" name="ends_on" value="{{ old('ends_on', now()->day <= 15 ? now()->copy()->day(15)->toDateString() : now()->copy()->endOfMonth()->toDateString()) }}" required></label>
                        <label>Pay date <span class="optional">(optional)</span><input type="date" name="pay_date" value="{{ old('pay_date') }}"></label>
                    </div>
                    <button class="button button-primary" type="submit">Generate payroll</button>
                </form>
            </article>

            <article class="panel payroll-tool-panel">
                <div class="panel-heading">
                    <div><span class="panel-kicker">EMPLOYEE SUPPORT</span><h2>Issue cash advance</h2></div>
                </div>
                <p class="muted-copy">HR-issued advances are approved immediately. Choose installment deductions while preparing an unpaid payroll.</p>
                <form method="POST" action="{{ route('payroll.advances.store') }}" class="payroll-form">
                    @csrf
                    <label>Employee
                        <select name="employee_id" required>
                            <option value="">Choose employee</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>{{ $employee->employee_number }} · {{ $employee->fullName() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="payroll-form-grid">
                        <label>Amount (₱)<input type="number" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required></label>
                        <label>Reason<input type="text" name="reason" maxlength="1000" value="{{ old('reason') }}" required></label>
                    </div>
                    <button class="button button-secondary" type="submit">Record advance</button>
                </form>
            </article>
        </section>
    @endif

    <section class="panel payroll-panel">
        <div class="payroll-section-heading">
            <div><span class="panel-kicker">SAVED PAYROLL</span><h2>Payroll analytics by period</h2></div>
            <span class="muted">{{ $year }}</span>
        </div>
        <div class="table-scroll">
            <table class="data-table payroll-table">
                <thead>
                    <tr><th>Period</th><th>Pay date</th><th>Employees</th><th>Gross</th><th>Deductions</th><th>Employer contributions</th><th>Net pay</th><th>Paid</th></tr>
                </thead>
                <tbody>
                    @forelse ($periods as $period)
                        <tr class="{{ $selectedPeriod?->is($period) ? 'payroll-selected-row' : '' }}">
                            <td><a class="table-action" href="{{ route('payroll.index', ['year' => $year, 'period_id' => $period->id]) }}">{{ $period->name }}</a><small>{{ $period->starts_on->format('M j') }} – {{ $period->ends_on->format('M j, Y') }}</small></td>
                            <td>{{ $period->pay_date?->format('M j, Y') ?? 'Not set' }}</td>
                            <td>{{ $period->employee_count }}</td>
                            <td>₱{{ number_format((float) $period->gross_total, 2) }}</td>
                            <td>₱{{ number_format((float) $period->deductions_total, 2) }}</td>
                            <td>₱{{ number_format((float) $period->employer_contributions_total, 2) }}</td>
                            <td><strong>₱{{ number_format((float) $period->net_total, 2) }}</strong></td>
                            <td><span class="status-badge {{ $period->paid_count === $period->employee_count && $period->employee_count > 0 ? 'status-active' : 'status-inactive' }}">{{ $period->paid_count }} / {{ $period->employee_count }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="8">No payroll periods have been generated for {{ $year }}. Create a period to calculate payroll from employee salary records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($periods->hasPages())
            <nav class="pagination-wrap" aria-label="Payroll period pages">
                @if ($periods->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $periods->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $periods->currentPage() }} of {{ $periods->lastPage() }}</span>
                @if ($periods->hasMorePages())
                    <a class="page-button" href="{{ $periods->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>

    @if ($selectedPeriod)
        <section class="panel payroll-panel">
            <div class="payroll-section-heading">
                <div><span class="panel-kicker">PERIOD DETAILS</span><h2>{{ $selectedPeriod->name }}</h2></div>
                <span class="status-badge {{ $selectedPeriod->status === 'paid' ? 'status-active' : 'status-inactive' }}">{{ ucfirst($selectedPeriod->status) }}</span>
            </div>
            <div class="table-scroll">
                <table class="data-table payroll-table">
                    <thead>
                        <tr><th>Employee</th><th>Basic pay</th><th>Overtime</th><th>Holiday</th><th>Allowances</th><th>Gross</th><th>Deductions</th><th>Employer contributions</th><th>Net pay</th><th>Status</th>@if ($canManage)<th>Action</th>@endif</tr>
                    </thead>
                    <tbody>
                        @forelse ($payrolls as $payroll)
                            <tr>
                                <td><strong>{{ $payroll->employee->fullName() }}</strong><small>{{ $payroll->employee->employee_number }}</small></td>
                                <td>₱{{ number_format((float) $payroll->basic_pay, 2) }}</td>
                                <td>₱{{ number_format((float) $payroll->overtime_pay, 2) }}</td>
                                <td>₱{{ number_format((float) $payroll->holiday_pay, 2) }}</td>
                                <td>₱{{ number_format((float) $payroll->allowances, 2) }}</td>
                                <td>₱{{ number_format((float) $payroll->gross_pay, 2) }}</td>
                                <td>₱{{ number_format((float) $payroll->deductions, 2) }}</td>
                                <td>₱{{ number_format((float) $payroll->employer_contributions, 2) }}</td>
                                <td><strong>₱{{ number_format((float) $payroll->net_pay, 2) }}</strong></td>
                                <td><span class="status-badge {{ $payroll->payment_status === 'paid' ? 'status-active' : 'status-inactive' }}">{{ ucfirst($payroll->payment_status) }}</span></td>
                                @if ($canManage)
                                    <td>
                                        @if ($payroll->payment_status === 'unpaid' && $selectedPeriod->status === 'draft')
                                            <a class="table-action" href="{{ route('payroll.edit', $payroll) }}">Review / pay</a>
                                        @else
                                            <span class="muted">Complete</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td class="table-empty" colspan="{{ $canManage ? 11 : 10 }}">No payroll entries in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="panel payroll-panel">
        <div class="payroll-section-heading">
            <div><span class="panel-kicker">ADVANCE LEDGER</span><h2>Cash advances</h2></div>
            <span class="muted">Latest 12 records</span>
        </div>
        <div class="table-scroll">
            <table class="data-table payroll-table">
                <thead><tr><th>Employee</th><th>Issued</th><th>Original amount</th><th>Balance</th><th>Status</th><th>Reason</th></tr></thead>
                <tbody>
                    @forelse ($advances as $advance)
                        <tr>
                            <td><strong>{{ $advance->employee->fullName() }}</strong><small>{{ $advance->employee->employee_number }}</small></td>
                            <td>{{ $advance->created_at->format('M j, Y') }}</td>
                            <td>₱{{ number_format((float) $advance->amount, 2) }}</td>
                            <td><strong>₱{{ number_format((float) $advance->balance, 2) }}</strong></td>
                            <td><span class="status-badge {{ $advance->status === 'settled' ? 'status-active' : 'status-inactive' }}">{{ ucfirst($advance->status) }}</span></td>
                            <td>{{ $advance->reason }}</td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="6">No cash advances have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="payroll-disclaimer">SSS, PhilHealth, Pag-IBIG, and semi-monthly withholding tax are calculated automatically from monthly basic salary and payroll earnings. All entered allowances are treated as taxable; verify non-taxable pay and annual tax reconciliation with your payroll accountant. Employer shares do not reduce employee net pay. Verify current agency schedules before remitting contributions.</p>
@endsection
