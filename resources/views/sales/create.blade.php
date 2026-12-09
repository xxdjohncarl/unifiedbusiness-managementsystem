@extends('layouts.app')

@section('title', 'New sale')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">POINT OF SALE</p>
            <h1>New sale</h1>
            <p>Choose products, confirm payment, then complete checkout.</p>
        </div>
        <a class="button button-secondary" href="{{ route('sales.index') }}">Back to sales</a>
    </section>

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Checkout could not be completed.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($products->isEmpty())
        <section class="panel empty-state">
            <h2>No active products</h2>
            <p>Add an active catalog product before starting a checkout.</p>
            @if (auth()->user()->hasPermission('inventory.manage'))
                <a class="button button-primary" href="{{ route('inventory.products.create') }}">Add product</a>
            @endif
        </section>
    @else
        <form method="POST" action="{{ route('sales.store') }}" class="pos-layout">
            @csrf
            <section class="panel pos-panel">
                <div class="panel-heading">
                    <div><h2>Items</h2><p>Add products to this checkout.</p></div>
                    <button class="button button-secondary" type="button" id="add-sale-item">＋ Add item</button>
                </div>

                @php($oldItems = old('items') ?: [['product_id' => '', 'quantity' => '1']])
                <div class="pos-item-list" id="sale-items">
                    @foreach ($oldItems as $index => $item)
                        <div class="pos-item-row" data-item-row>
                            <label>
                                Product
                                <select name="items[{{ $index }}][product_id]" data-product-select required>
                                    <option value="">Choose product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" data-price="{{ $product->selling_price }}" @selected((string) ($item['product_id'] ?? '') === (string) $product->id)>
                                            {{ $product->name }} · {{ $product->sku }} · ₱{{ number_format((float) $product->selling_price, 2) }}{{ $product->tracks_inventory ? ' · Stock '.number_format((float) $product->stock_on_hand, 3) : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                Quantity
                                <input name="items[{{ $index }}][quantity]" type="number" min="0.001" step="0.001" value="{{ $item['quantity'] ?? '1' }}" data-quantity-input required>
                            </label>
                            <strong class="pos-line-total" data-line-total>₱0.00</strong>
                            <button class="table-action pos-remove-item" type="button" data-remove-item aria-label="Remove item">Remove</button>
                        </div>
                    @endforeach
                </div>

                <template id="sale-item-template">
                    <div class="pos-item-row" data-item-row>
                        <label>
                            Product
                            <select name="items[__INDEX__][product_id]" data-product-select required>
                                <option value="">Choose product</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-price="{{ $product->selling_price }}">
                                        {{ $product->name }} · {{ $product->sku }} · ₱{{ number_format((float) $product->selling_price, 2) }}{{ $product->tracks_inventory ? ' · Stock '.number_format((float) $product->stock_on_hand, 3) : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Quantity
                            <input name="items[__INDEX__][quantity]" type="number" min="0.001" step="0.001" value="1" data-quantity-input required>
                        </label>
                        <strong class="pos-line-total" data-line-total>₱0.00</strong>
                        <button class="table-action pos-remove-item" type="button" data-remove-item aria-label="Remove item">Remove</button>
                    </div>
                </template>
            </section>

            <section class="panel pos-panel pos-payment">
                <h2>Payment</h2>
                <label class="form-field">
                    <span>Customer <small>Optional</small></span>
                    <select name="customer_id">
                        <option value="">Walk-in customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' · '.$customer->phone : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field">
                    <span>Payment method</span>
                    <select name="payment_method" id="payment-method" required>
                        @foreach (['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Bank transfer', 'mobile_wallet' => 'Mobile wallet'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method', 'cash') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field" id="reference-field" hidden>
                    <span>Payment reference</span>
                    <input type="text" name="reference_number" value="{{ old('reference_number') }}" maxlength="120">
                </label>
                <div class="pos-total-line"><span>VATable sales (excl. VAT)</span><strong id="sale-subtotal">₱0.00</strong></div>
                <div class="pos-total-line"><span>VAT ({{ $vatRatePercent }}% included)</span><strong id="sale-vat">₱0.00</strong></div>
                <div class="pos-total-line pos-grand-total"><span>Total due (VAT inclusive)</span><strong id="sale-total">₱0.00</strong></div>
                <label class="form-field">
                    <span>Amount tendered</span>
                    <input type="number" name="amount_tendered" min="0.01" step="0.01" value="{{ old('amount_tendered') }}" id="amount-tendered" required>
                </label>
                <div class="pos-total-line"><span>Change</span><strong id="sale-change">₱0.00</strong></div>
                <p class="pos-payment-note">Listed prices include {{ $vatRatePercent }}% VAT. Non-cash payments must match the total exactly.</p>
                <button class="button button-primary button-wide" type="submit">Complete sale</button>
            </section>
        </form>

        <script>
            const saleItems = document.querySelector('#sale-items');
            const itemTemplate = document.querySelector('#sale-item-template');
            const amountTendered = document.querySelector('#amount-tendered');
            const paymentMethod = document.querySelector('#payment-method');
            const referenceField = document.querySelector('#reference-field');
            const vatRatePercent = {{ $vatRatePercent }};
            let nextSaleItemIndex = {{ max(array_map('intval', array_keys($oldItems))) + 1 }};

            function formatCurrency(amount) {
                return '₱' + (amount / 100).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function updateSaleTotals() {
                let subtotalCents = 0;
                saleItems.querySelectorAll('[data-item-row]').forEach((row) => {
                    const selectedProduct = row.querySelector('[data-product-select]').selectedOptions[0];
                    const priceCents = Math.round(Number(selectedProduct.dataset.price || 0) * 100);
                    const quantityMilliUnits = Math.round(Number(row.querySelector('[data-quantity-input]').value || 0) * 1000);
                    const lineCents = Math.round(priceCents * quantityMilliUnits / 1000);
                    subtotalCents += lineCents;
                    row.querySelector('[data-line-total]').textContent = formatCurrency(lineCents);
                });
                const vatCents = Math.round(subtotalCents * vatRatePercent / (100 + vatRatePercent));
                document.querySelector('#sale-subtotal').textContent = formatCurrency(subtotalCents - vatCents);
                document.querySelector('#sale-vat').textContent = formatCurrency(vatCents);
                document.querySelector('#sale-total').textContent = formatCurrency(subtotalCents);
                document.querySelector('#sale-change').textContent = formatCurrency(
                    paymentMethod.value === 'cash'
                        ? Math.max(0, Math.round(Number(amountTendered.value || 0) * 100) - subtotalCents)
                        : 0
                );
            }

            document.querySelector('#add-sale-item').addEventListener('click', () => {
                const row = itemTemplate.content.firstElementChild.cloneNode(true);
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replaceAll('__INDEX__', String(nextSaleItemIndex));
                });
                nextSaleItemIndex += 1;
                saleItems.appendChild(row);
                updateSaleTotals();
            });

            saleItems.addEventListener('input', updateSaleTotals);
            saleItems.addEventListener('change', updateSaleTotals);
            saleItems.addEventListener('click', (event) => {
                if (event.target.matches('[data-remove-item]') && saleItems.querySelectorAll('[data-item-row]').length > 1) {
                    event.target.closest('[data-item-row]').remove();
                    updateSaleTotals();
                }
            });
            amountTendered.addEventListener('input', updateSaleTotals);
            paymentMethod.addEventListener('change', () => {
                const requiresReference = paymentMethod.value !== 'cash';
                referenceField.hidden = !requiresReference;
                referenceField.querySelector('input').required = requiresReference;
                updateSaleTotals();
            });

            paymentMethod.dispatchEvent(new Event('change'));
            updateSaleTotals();
        </script>
    @endif
@endsection
