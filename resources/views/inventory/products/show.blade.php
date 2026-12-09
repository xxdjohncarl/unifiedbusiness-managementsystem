@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">INVENTORY · PRODUCT DETAILS</p>
            <h1>{{ $product->name }}</h1>
            <p>Review product information and stock status.</p>
        </div>
        <div class="page-heading-actions">
            <a class="button button-secondary" href="{{ route('inventory.products.index') }}">← Inventory</a>
            @if (auth()->user()->hasPermission('inventory.manage'))
                <a class="button button-primary" href="{{ route('inventory.products.edit', $product) }}">Edit product</a>
            @endif
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Please review the stock adjustment.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel product-detail-panel">
        <div class="product-detail-photo-wrap">
            @if ($product->image_path)
                <img class="product-detail-photo" src="{{ Storage::disk('public')->url($product->image_path) }}" alt="{{ $product->name }}">
            @else
                <span class="product-detail-photo-placeholder" aria-label="No product photo">No photo</span>
            @endif
        </div>
        <div class="product-detail-content">
            <span class="panel-kicker">PRODUCT INFORMATION</span>
            <dl class="product-detail-grid">
                <div><dt>Item code</dt><dd>{{ $product->sku }}</dd></div>
                <div><dt>Barcode</dt><dd>{{ $product->barcode ?: '—' }}</dd></div>
                <div><dt>Category</dt><dd>{{ $product->category?->name ?? 'Uncategorized' }}</dd></div>
                <div><dt>Brand</dt><dd>{{ $product->brand?->name ?? 'Unbranded' }}</dd></div>
                <div><dt>Quantity</dt><dd>{{ $product->tracks_inventory ? number_format((float) $product->stock_on_hand, 3) : 'Not tracked' }}</dd></div>
                <div><dt>Unit</dt><dd>{{ $product->unit->abbreviation }}</dd></div>
                @if (auth()->user()->hasPermission('inventory.manage'))
                    <div><dt>Cost price</dt><dd>₱{{ number_format((float) $product->purchase_price, 2) }}</dd></div>
                @endif
                <div><dt>Selling price</dt><dd>₱{{ number_format((float) $product->selling_price, 2) }}</dd></div>
                <div>
                    <dt>Stock status</dt>
                    <dd>
                        @if (! $product->tracks_inventory)
                            <span class="status-badge status-inactive">Not tracked</span>
                        @elseif ((float) $product->stock_on_hand <= 0)
                            <span class="stock-badge stock-out">Out of Stock</span>
                        @elseif ((float) $product->stock_on_hand <= (float) $product->reorder_level)
                            <span class="stock-badge stock-low">Low Stock</span>
                        @else
                            <span class="stock-badge stock-ok">In Stock</span>
                        @endif
                    </dd>
                </div>
                <div><dt>Availability</dt><dd>{{ $product->is_active ? 'Available for sale' : 'Unavailable for sale' }}</dd></div>
                <div class="product-detail-description"><dt>Specs</dt><dd>{{ $product->specifications ?: 'No specifications provided.' }}</dd></div>
                <div class="product-detail-description"><dt>Description</dt><dd>{{ $product->description ?: 'No description provided.' }}</dd></div>
            </dl>
        </div>
    </section>

    @if (auth()->user()->hasPermission('inventory.adjust') && $product->tracks_inventory)
        <section class="panel stock-adjust-panel product-stock-panel" id="stock-adjustments">
            <div class="panel-heading">
                <div><span class="panel-kicker">STOCK CONTROL</span><h2>Stock In / Out</h2></div>
                <span class="stock-badge {{ (float) $product->stock_on_hand <= 0 ? 'stock-out' : ((float) $product->stock_on_hand <= (float) $product->reorder_level ? 'stock-low' : 'stock-ok') }}">{{ number_format((float) $product->stock_on_hand, 3) }} {{ $product->unit->abbreviation }}</span>
            </div>
            <p class="muted-copy">Every stock change is recorded in the inventory ledger.</p>
            <form method="POST" action="{{ route('inventory.products.adjustments.store', $product) }}" class="product-stock-form">
                @csrf
                <label>Adjustment type
                    <select name="direction" required>
                        <option value="increase">Stock In</option>
                        <option value="decrease">Stock Out</option>
                    </select>
                </label>
                <label>Quantity<input name="quantity" type="number" step="0.001" min="0.001" required></label>
                <label>Reason<textarea name="notes" rows="2" maxlength="1000" required placeholder="Reason for stock change"></textarea></label>
                <button class="button button-secondary" type="submit">Record adjustment</button>
            </form>
        </section>
    @endif
@endsection
