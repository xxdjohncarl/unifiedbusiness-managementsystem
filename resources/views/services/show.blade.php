@extends('layouts.app')

@section('title', 'Service job')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">REPAIR &amp; TECHNICAL SERVICE</p>
            <h1>{{ $job->job_number }}</h1>
            <p>{{ $job->customer->name }} · {{ $job->device_type }} · {{ str($job->status)->replace('_', ' ')->title() }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('services.index') }}">Back to jobs</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Service job action could not be saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="service-detail-grid">
        <div class="panel service-detail-card">
            <h2>Device &amp; issue</h2>
            <dl>
                <div><dt>Customer</dt><dd>{{ $job->customer->name }}</dd></div>
                <div><dt>Contact</dt><dd>{{ $job->customer_contact ?? '—' }}</dd></div>
                <div><dt>Device</dt><dd>{{ trim($job->device_brand.' '.$job->device_model) ?: $job->device_type }}</dd></div>
                <div><dt>Serial number</dt><dd>{{ $job->serial_number ?? '—' }}</dd></div>
                <div><dt>Reported problem</dt><dd>{{ $job->reported_problem }}</dd></div>
                <div><dt>Requested service</dt><dd>{{ $job->requested_service }}</dd></div>
                <div><dt>Quoted price</dt><dd>₱{{ number_format((float) $job->service_price, 2) }}</dd></div>
                <div><dt>Payment status</dt><dd>{{ str($job->payment_status)->replace('_', ' ')->title() }}</dd></div>
                <div><dt>Expected completion</dt><dd>{{ $job->expected_completion_at?->format('M j, Y') ?? '—' }}</dd></div>
            </dl>
        </div>

        <div class="panel service-detail-card">
            <h2>Assignment history</h2>
            @forelse ($job->assignments as $assignment)
                <div class="service-history-item">
                    <strong>{{ $assignment->employee?->fullName() ?? $assignment->technician?->name ?? 'Former technician' }}</strong>
                    <span>{{ $assignment->assigned_at->format('M j, Y g:i A') }}{{ $assignment->ended_at ? ' – '.$assignment->ended_at->format('M j, Y g:i A') : ' · Active' }}</span>
                </div>
            @empty
                <p class="muted-copy">No technician has been assigned.</p>
            @endforelse
            @if (auth()->user()->hasPermission('services.assign') && ! in_array($job->status, ['completed', 'released', 'cancelled'], true))
                <form method="POST" action="{{ route('services.assignments.store', $job) }}" class="service-action-form">
                    @csrf
                    <label class="form-field"><span>Assign technician</span>
                        <select name="assignee" required>
                            <option value="" disabled selected hidden>Choose technician</option>
                            @if ($technicianEmployees->isNotEmpty())
                                <optgroup label="Technician employees">
                                    @foreach ($technicianEmployees as $employee)
                                        <option value="employee:{{ $employee->id }}">{{ $employee->fullName() }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if ($technicians->isNotEmpty())
                                <optgroup label="Technician accounts">
                                    @foreach ($technicians as $technician)
                                        <option value="user:{{ $technician->id }}">{{ $technician->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </label>
                    <label class="form-field"><span>Assignment note</span><input name="notes" maxlength="2000"></label>
                    @if ($technicianEmployees->isNotEmpty())
                        <p class="muted-copy">Technician employees can be assigned without a login. Link an active Technician user account for them to update jobs in the app.</p>
                    @endif
                    <button class="button button-secondary" type="submit">Assign</button>
                </form>
            @endif
        </div>
    </section>

    @if ($job->status === 'completed' && $job->sale_id === null && auth()->user()->hasPermission('services.bill'))
        <section class="panel service-history-panel">
            <h2>Bill &amp; release device</h2>
            <p>Bill the quoted service fee and recorded parts at their current selling prices. Full payment is required before release.</p>
            <div class="pos-total-line"><span>Service fee</span><strong>₱{{ number_format((float) $job->service_price, 2) }}</strong></div>
            <div class="pos-total-line"><span>Parts</span><strong>₱{{ number_format(max(0, $billingTotal - (float) $job->service_price), 2) }}</strong></div>
            <div class="pos-total-line"><span>VATable sales (excl. VAT)</span><strong>₱{{ number_format($billingSubtotal, 2) }}</strong></div>
            <div class="pos-total-line"><span>VAT ({{ $vatRatePercent }}% included)</span><strong>₱{{ number_format($billingTax, 2) }}</strong></div>
            <div class="pos-total-line pos-grand-total"><span>Total due (VAT inclusive)</span><strong>₱{{ number_format($billingTotal, 2) }}</strong></div>
            <form method="POST" action="{{ route('services.bill', $job) }}" class="service-action-form">
                @csrf
                <label class="form-field">
                    <span>Payment method</span>
                    <select name="payment_method" id="service-payment-method" required>
                        @foreach (['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Bank transfer', 'mobile_wallet' => 'Mobile wallet'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method', 'cash') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field" id="service-reference-field" @if (old('payment_method', 'cash') === 'cash') hidden @endif>
                    <span>Payment reference</span>
                    <input type="text" name="reference_number" value="{{ old('reference_number') }}" maxlength="120">
                </label>
                <label class="form-field">
                    <span>Amount tendered</span>
                    <input type="number" name="amount_tendered" id="service-amount-tendered" min="0.01" step="0.01" value="{{ old('amount_tendered', number_format($billingTotal, 2, '.', '')) }}" required>
                </label>
                <div class="pos-total-line"><span>Change</span><strong id="service-change">₱0.00</strong></div>
                <button class="button button-primary" type="submit">Collect payment &amp; release device</button>
            </form>
        </section>
    @endif

    @if ($job->sale && auth()->user()->hasPermission('sales.view'))
        <section class="panel service-history-panel">
            <h2>Billing receipt</h2>
            <p>{{ $job->sale->sale_number }} · ₱{{ number_format((float) $job->sale->total, 2) }}</p>
            <a class="button button-secondary" href="{{ route('sales.show', $job->sale) }}">View receipt</a>
        </section>
    @endif

    <section class="service-work-grid">
        @if (auth()->user()->hasPermission('services.update') && ! in_array($job->status, ['completed', 'released', 'cancelled'], true))
            <form method="POST" action="{{ route('services.updates.store', $job) }}" class="panel service-action-panel">
                @csrf
                <h2>Update job</h2>
                <label class="form-field"><span>Status</span><select name="status" required>@foreach (['pending' => 'Pending', 'diagnosed' => 'Diagnosed', 'in_progress' => 'In progress', 'waiting_for_parts' => 'Waiting for parts', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)<option value="{{ $value }}" @selected($job->status === $value)>{{ $label }}</option>@endforeach</select></label>
                <label class="form-field"><span>Work notes</span><textarea name="notes" rows="4" maxlength="2000" required></textarea></label>
                <button class="button button-primary" type="submit">Save update</button>
            </form>
        @endif

        @if (auth()->user()->hasPermission('services.parts.record') && ! in_array($job->status, ['completed', 'released', 'cancelled'], true))
            <form method="POST" action="{{ route('services.parts.store', $job) }}" class="panel service-action-panel">
                @csrf
                <h2>Record parts used</h2>
                <label class="form-field"><span>Inventory item</span><select name="product_id" required><option value="">Choose part</option>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} · {{ $product->sku }} · {{ number_format((float) $product->stock_on_hand, 3) }} on hand</option>@endforeach</select></label>
                <label class="form-field"><span>Quantity</span><input name="quantity" type="number" min="0.001" step="0.001" required></label>
                <label class="form-field"><span>Usage note</span><input name="notes" maxlength="1000" required></label>
                <button class="button button-primary" type="submit">Deduct parts</button>
            </form>
        @endif
    </section>

    @if ($job->partsUsed->isNotEmpty())
        <section class="panel service-history-panel">
            <h2>Parts used</h2>
            <div class="table-scroll">
                <table class="data-table"><thead><tr><th>Part</th><th>Quantity</th><th>Unit cost</th><th>Note</th></tr></thead><tbody>
                    @foreach ($job->partsUsed as $part)
                        <tr><td>{{ $part->product->name }}</td><td>{{ number_format((float) $part->quantity, 3) }}</td><td>₱{{ number_format((float) $part->unit_cost, 2) }}</td><td>{{ $part->notes }}</td></tr>
                    @endforeach
                </tbody></table>
            </div>
        </section>
    @endif

    <section class="panel service-history-panel">
        <h2>Job timeline</h2>
        @forelse ($job->updates as $update)
            <div class="service-history-item">
                <strong>{{ $update->status ? str($update->status)->replace('_', ' ')->title() : 'Job note' }}</strong>
                <span>{{ $update->user?->name ?? 'System' }} · {{ $update->created_at->format('M j, Y g:i A') }}</span>
                <p>{{ $update->notes }}</p>
            </div>
        @empty
            <p class="muted-copy">No updates have been recorded.</p>
        @endforelse
    </section>

    <script>
        const servicePaymentMethod = document.querySelector('#service-payment-method');
        const serviceReferenceField = document.querySelector('#service-reference-field');
        const serviceAmountTendered = document.querySelector('#service-amount-tendered');
        const serviceChange = document.querySelector('#service-change');
        const serviceTotalCents = {{ (int) round($billingTotal * 100) }};

        if (servicePaymentMethod && serviceReferenceField) {
            const updateServiceReference = () => {
                const requiresReference = servicePaymentMethod.value !== 'cash';
                serviceReferenceField.hidden = !requiresReference;
                serviceReferenceField.querySelector('input').required = requiresReference;
            };

            servicePaymentMethod.addEventListener('change', updateServiceReference);
            updateServiceReference();
        }

        if (servicePaymentMethod && serviceAmountTendered && serviceChange) {
            const updateServiceChange = () => {
                const tenderedCents = Math.round(Number(serviceAmountTendered.value || 0) * 100);
                const changeCents = servicePaymentMethod.value === 'cash'
                    ? Math.max(0, tenderedCents - serviceTotalCents)
                    : 0;

                serviceChange.textContent = '₱' + (changeCents / 100).toLocaleString('en-PH', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });
            };

            serviceAmountTendered.addEventListener('input', updateServiceChange);
            servicePaymentMethod.addEventListener('change', updateServiceChange);
            updateServiceChange();
        }
    </script>
@endsection
