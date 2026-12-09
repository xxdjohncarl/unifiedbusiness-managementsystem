@extends('layouts.app')

@section('title', 'Review payroll')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">PAYROLL · {{ strtoupper($payroll->period->name) }}</p>
            <h1>Review payroll</h1>
            <p>{{ $payroll->employee->fullName() }} · {{ $payroll->employee->employee_number }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('payroll.index', ['year' => $payroll->period->starts_on->year, 'period_id' => $payroll->payroll_period_id]) }}">← Payroll</a>
    </section>

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Payroll was not saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif
    @unless ($hasStatutoryCalculations)
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Recalculate this payroll before paying it.</span>
            <span>This payroll predates automatic statutory calculations. Save the payroll calculation to record its employee deductions and employer contributions.</span>
        </div>
    @endunless

    <section class="payroll-stats payroll-edit-stats">
        <article><span>Basic pay</span><strong>₱{{ number_format((float) $payroll->basic_pay, 2) }}</strong></article>
        <article><span>Current gross</span><strong>₱{{ number_format((float) $payroll->gross_pay, 2) }}</strong></article>
        <article><span>Current deductions</span><strong>₱{{ number_format((float) $payroll->deductions, 2) }}</strong></article>
        <article><span>Current net pay</span><strong>₱{{ number_format((float) $payroll->net_pay, 2) }}</strong></article>
    </section>

    <section class="panel payroll-panel">
        <div class="payroll-section-heading">
            <div><span class="panel-kicker">AUTOMATIC STATUTORY CALCULATIONS</span><h2>Employee deductions and employer shares</h2></div>
        </div>
        <p class="muted-copy payroll-statutory-intro">SSS, PhilHealth, Pag-IBIG, and withholding tax are recalculated when this payroll is saved. Employer shares are shown separately and are not deducted from take-home pay.</p>
        <div class="payroll-stats payroll-statutory-stats">
            <article>
                <span>Employee deductions</span>
                @foreach ($payroll->details->whereIn('component_type', ['statutory_deduction', 'income_tax']) as $detail)
                    <small>{{ $detail->description }} · ₱{{ number_format((float) $detail->amount, 2) }}</small>
                @endforeach
            </article>
            <article>
                <span>Employer contributions</span>
                @foreach ($payroll->details->where('component_type', 'employer_contribution') as $detail)
                    <small>{{ $detail->description }} · ₱{{ number_format((float) $detail->amount, 2) }}</small>
                @endforeach
                <strong>Total ₱{{ number_format((float) $payroll->employer_contributions, 2) }}</strong>
            </article>
        </div>
    </section>

    <section class="panel payroll-edit-panel">
        <div class="panel-heading">
            <div><span class="panel-kicker">MANUAL PAY COMPONENTS</span><h2>Calculate this pay period</h2></div>
        </div>
        <p class="muted-copy">Monthly basic salary is split into semi-monthly cutoffs. Add actual earnings and deductions for this period. All entered allowances are treated as taxable; contributions use monthly basic salary. Deductions cannot exceed gross pay.</p>
        <form method="POST" action="{{ route('payroll.update', $payroll) }}" class="payroll-form">
            @csrf
            @method('PUT')
            <div class="payroll-form-grid">
                <label>Basic pay (₱)<input type="number" value="{{ number_format((float) $payroll->basic_pay, 2, '.', '') }}" readonly></label>
                <label>Overtime pay (₱)<input type="number" name="overtime_pay" min="0" step="0.01" value="{{ old('overtime_pay', number_format((float) $payroll->overtime_pay, 2, '.', '')) }}" required></label>
                <label>Holiday pay (₱)<input type="number" name="holiday_pay" min="0" step="0.01" value="{{ old('holiday_pay', number_format((float) $payroll->holiday_pay, 2, '.', '')) }}" required></label>
                <label>Allowances (₱)<input type="number" name="allowances" min="0" step="0.01" value="{{ old('allowances', number_format((float) $payroll->allowances, 2, '.', '')) }}" required></label>
                <label>Other deductions (₱)<input type="number" name="manual_deductions" min="0" step="0.01" value="{{ old('manual_deductions', number_format((float) $payroll->details->whereIn('component_type', ['manual_deduction', 'deduction'])->sum('amount'), 2, '.', '')) }}" required></label>
            </div>

            <div class="payroll-advance-list">
                <div><span class="panel-kicker">CASH ADVANCE INSTALLMENTS</span><h3>Deduct from this payroll</h3></div>
                @forelse ($advances as $advance)
                    <label class="payroll-advance-row">
                        <span><strong>{{ $advance->reason }}</strong><small>Balance ₱{{ number_format((float) $advance->balance, 2) }}</small></span>
                        <span class="payroll-advance-input"><span>Installment ₱</span><input type="number" name="advance_repayments[{{ $advance->id }}]" min="0" max="{{ number_format((float) $advance->balance, 2, '.', '') }}" step="0.01" value="{{ old('advance_repayments.'.$advance->id, number_format((float) ($savedRepayments[$advance->id] ?? 0), 2, '.', '')) }}"></span>
                    </label>
                @empty
                    <p class="muted-copy">This employee has no outstanding approved cash advances.</p>
                @endforelse
            </div>

            <button class="button button-primary" type="submit">Save payroll calculation</button>
        </form>
    </section>

    <section class="panel payroll-payment-panel">
        <div>
            <span class="panel-kicker">PAYMENT</span>
            <h2>Mark as paid</h2>
            <p class="muted-copy">This records payment and applies the saved cash advance installments to outstanding balances. This action cannot be undone.</p>
        </div>
        <form method="POST" action="{{ route('payroll.paid', $payroll) }}" onsubmit="return confirm('Mark this payroll as paid and apply its cash advance installments?')">
            @csrf
            <button class="button button-primary" type="submit" @disabled(! $hasStatutoryCalculations || (float) $payroll->net_pay < 0)>Mark ₱{{ number_format((float) $payroll->net_pay, 2) }} paid</button>
        </form>
    </section>
@endsection
