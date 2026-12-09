@extends('layouts.app')

@section('title', 'New purchase order')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">SUPPLY &amp; RECEIVING</p>
            <h1>New purchase order</h1>
            <p>Record supplier costs and quantities before goods arrive.</p>
        </div>
        <a class="button button-secondary" href="{{ route('purchasing.orders.index') }}">Back to orders</a>
    </section>

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Purchase order could not be saved.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($suppliers->isEmpty())
        <section class="panel empty-state">
            <h2>Add a supplier first</h2>
            <p>Purchase orders need an active supplier.</p>
            <a class="button button-primary" href="{{ route('purchasing.suppliers.index') }}">Manage suppliers</a>
        </section>
    @elseif ($products->isEmpty())
        <section class="panel empty-state">
            <h2>No stock-tracked products</h2>
            <p>Add active products with inventory tracking before creating a purchase order.</p>
            @if (auth()->user()->hasPermission('inventory.manage'))
                <a class="button button-primary" href="{{ route('inventory.products.create') }}">Add product</a>
            @endif
        </section>
    @else
        <form method="POST" action="{{ route('purchasing.orders.store') }}" class="pos-layout">
            @csrf
            <section class="panel pos-panel">
                <div class="panel-heading">
                    <div><h2>Order items</h2><p>Purchase costs are captured per order line.</p></div>
                    <button class="button button-secondary" type="button" id="add-order-item">＋ Add item</button>
                </div>
                @php($oldItems = old('items') ?: [['product_id' => '', 'quantity' => '1', 'unit_cost' => '']])
                <div class="pos-item-list" id="order-items">
                    @foreach ($oldItems as $index => $item)
                        <div class="pos-item-row" data-order-row>
                            <label>
                                Product
                                <select name="items[{{ $index }}][product_id]" data-order-product required>
                                    <option value="">Choose product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" data-cost="{{ $product->purchase_price }}" @selected((string) ($item['product_id'] ?? '') === (string) $product->id)>
                                            {{ $product->name }} · {{ $product->sku }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Quantity<input name="items[{{ $index }}][quantity]" type="number" min="0.001" step="0.001" value="{{ $item['quantity'] ?? '1' }}" data-order-quantity required></label>
                            <label>Unit cost<input name="items[{{ $index }}][unit_cost]" type="number" min="0" step="0.01" value="{{ $item['unit_cost'] ?? '' }}" data-order-cost required></label>
                            <button class="table-action pos-remove-item" type="button" data-remove-order aria-label="Remove item">Remove</button>
                        </div>
                    @endforeach
                </div>
                <template id="order-item-template">
                    <div class="pos-item-row" data-order-row>
                        <label>
                            Product
                            <select name="items[__INDEX__][product_id]" data-order-product required>
                                <option value="">Choose product</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-cost="{{ $product->purchase_price }}">{{ $product->name }} · {{ $product->sku }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Quantity<input name="items[__INDEX__][quantity]" type="number" min="0.001" step="0.001" value="1" data-order-quantity required></label>
                        <label>Unit cost<input name="items[__INDEX__][unit_cost]" type="number" min="0" step="0.01" data-order-cost required></label>
                        <button class="table-action pos-remove-item" type="button" data-remove-order aria-label="Remove item">Remove</button>
                    </div>
                </template>
                <p class="order-estimate">Estimated order total: <strong id="order-total">₱0.00</strong></p>
            </section>

            <section class="panel pos-panel pos-payment">
                <h2>Supplier details</h2>
                <label class="form-field">
                    <span>Supplier</span>
                    <select name="supplier_id" required>
                        <option value="">Choose supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }} · {{ $supplier->supplier_code }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field"><span>Expected delivery <small>Optional</small></span><input type="date" name="expected_at" min="{{ today()->toDateString() }}" value="{{ old('expected_at') }}"></label>
                <label class="form-field"><span>Notes <small>Optional</small></span><textarea name="notes" rows="4" maxlength="2000">{{ old('notes') }}</textarea></label>
                <p class="pos-payment-note">Creating an order does not change stock. Inventory is updated only when a receipt is recorded.</p>
                <button class="button button-primary button-wide" type="submit">Create purchase order</button>
            </section>
        </form>

        <script>
            const orderItems = document.querySelector('#order-items');
            const orderTemplate = document.querySelector('#order-item-template');
            const orderTotal = document.querySelector('#order-total');
            let nextOrderItemIndex = {{ max(array_map('intval', array_keys($oldItems))) + 1 }};

            function updateOrderTotal() {
                let totalCents = 0;
                orderItems.querySelectorAll('[data-order-row]').forEach((row) => {
                    const quantityMilliUnits = Math.round(Number(row.querySelector('[data-order-quantity]').value || 0) * 1000);
                    const costCents = Math.round(Number(row.querySelector('[data-order-cost]').value || 0) * 100);
                    totalCents += Math.round(quantityMilliUnits * costCents / 1000);
                });
                orderTotal.textContent = '₱' + (totalCents / 100).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            document.querySelector('#add-order-item').addEventListener('click', () => {
                const row = orderTemplate.content.firstElementChild.cloneNode(true);
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replaceAll('__INDEX__', String(nextOrderItemIndex));
                });
                nextOrderItemIndex += 1;
                orderItems.appendChild(row);
            });
            orderItems.addEventListener('change', (event) => {
                if (event.target.matches('[data-order-product]')) {
                    const cost = event.target.selectedOptions[0].dataset.cost;
                    if (cost !== undefined) {
                        event.target.closest('[data-order-row]').querySelector('[data-order-cost]').value = cost;
                    }
                }
                updateOrderTotal();
            });
            orderItems.addEventListener('input', updateOrderTotal);
            orderItems.addEventListener('click', (event) => {
                if (event.target.matches('[data-remove-order]') && orderItems.querySelectorAll('[data-order-row]').length > 1) {
                    event.target.closest('[data-order-row]').remove();
                    updateOrderTotal();
                }
            });
            updateOrderTotal();
        </script>
    @endif
@endsection
