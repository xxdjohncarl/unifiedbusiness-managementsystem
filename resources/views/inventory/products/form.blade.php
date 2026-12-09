@extends('layouts.app')

@section('title', $product ? 'Edit product' : 'Add product')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">INVENTORY · PRODUCT CATALOG</p>
            <h1>{{ $product ? 'Manage product' : 'Add product' }}</h1>
            <p>{{ $product ? 'Update catalog details or record a stock adjustment.' : 'Add product details, pricing, and starting stock.' }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('inventory.products.index') }}">← Inventory</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Please review the highlighted information.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="form-layout {{ $product ? 'edit-product-layout' : 'create-product-layout' }}">
        <section class="panel form-panel">
            <div class="panel-heading">
                <div><span class="panel-kicker">PRODUCT DETAILS</span><h2>Catalog information</h2></div>
            </div>
            <form method="POST" enctype="multipart/form-data" action="{{ $product ? route('inventory.products.update', $product) : route('inventory.products.store') }}" class="product-form">
                @csrf
                @if ($product)
                    @method('PUT')
                @endif
                <div class="form-grid">
                    <label>Product name<input name="name" value="{{ old('name', $product?->name) }}" maxlength="255" required></label>
                    <label>SKU<input name="sku" value="{{ old('sku', $product?->sku) }}" maxlength="80" required></label>
                    <label><span class="product-field-label">Barcode <span class="optional">(optional)</span></span><input name="barcode" value="{{ old('barcode', $product?->barcode) }}" maxlength="120"></label>
                    <label>Category
                        <select name="category_id">
                            <option value="">Uncategorized</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Brand
                        <input name="brand" type="text" list="product-brands" value="{{ old('brand', $product?->brand?->name) }}" maxlength="255" autocomplete="off">
                        <datalist id="product-brands">
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->name }}"></option>
                            @endforeach
                        </datalist>
                        <span class="product-field-hint">Type a brand name or choose a suggestion.</span>
                    </label>
                    <label>Unit
                        <select name="unit_id" required>
                            <option value="">Choose unit</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" @selected((string) old('unit_id', $product?->unit_id) === (string) $unit->id)>{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Purchase price<input name="purchase_price" type="number" step="0.01" min="0" value="{{ old('purchase_price', $product?->purchase_price ?? '0.00') }}" required></label>
                    <label>Selling price<input name="selling_price" type="number" step="0.01" min="0" value="{{ old('selling_price', $product?->selling_price ?? '0.00') }}" required></label>
                    <label>Reorder level<input name="reorder_level" type="number" step="0.001" min="0" value="{{ old('reorder_level', $product?->reorder_level ?? '0') }}" required></label>
                    @unless ($product)
                        <label>Opening stock<input name="initial_stock" type="number" step="0.001" min="0" value="{{ old('initial_stock', '0') }}" required></label>
                    @endunless
                    <label>Product photo
                        <input name="image" type="file" accept=".jpg,.jpeg,.png,.webp" @if ($product) aria-describedby="product-photo-help" @endif>
                        <span class="optional" id="product-photo-help">JPG, PNG, or WebP; maximum 2 MB. Optional.</span>
                    </label>
                </div>
                @if ($product?->image_path)
                    <img class="product-form-photo" src="{{ Storage::disk('public')->url($product->image_path) }}" alt="{{ $product->name }}">
                @endif
                <div class="product-notes-grid">
                    <label>Specs<textarea name="specifications" rows="4" maxlength="5000" placeholder="Product specifications, size, model, or key features">{{ old('specifications', $product?->specifications) }}</textarea></label>
                    <label>Description<textarea name="description" rows="4" maxlength="5000" placeholder="Add a short product description">{{ old('description', $product?->description) }}</textarea></label>
                </div>
                <label class="checkbox-row product-toggle"><input type="checkbox" name="tracks_inventory" value="1" @checked(old('tracks_inventory', $product?->tracks_inventory ?? true))><span>Track stock for this product</span></label>
                <label class="checkbox-row product-toggle"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))><span>Available for sale</span></label>
                <button class="button button-primary" type="submit">{{ $product ? 'Save product' : 'Create product' }}</button>
            </form>
        </section>

        @if ($product)
            <section class="panel stock-adjust-panel" id="stock-adjustments">
                <div class="panel-heading">
                    <div><span class="panel-kicker">STOCK CONTROL</span><h2>Current balance</h2></div>
                    <span class="stock-badge {{ (float) $product->stock_on_hand <= 0 ? 'stock-out' : ((float) $product->stock_on_hand <= (float) $product->reorder_level ? 'stock-low' : 'stock-ok') }}">{{ number_format((float) $product->stock_on_hand, 3) }}</span>
                </div>
                <p class="muted-copy">Stock is changed only through recorded movements. Adjustments are written to the inventory ledger.</p>
                @if (auth()->user()->hasPermission('inventory.adjust') && $product->tracks_inventory)
                    <form method="POST" action="{{ route('inventory.products.adjustments.store', $product) }}" class="product-form">
                        @csrf
                        <label>Adjustment type
                            <select name="direction" required>
                                <option value="increase">Stock In</option>
                                <option value="decrease">Stock Out</option>
                            </select>
                        </label>
                        <label>Quantity<input name="quantity" type="number" step="0.001" min="0.001" required></label>
                        <label>Reason<textarea name="notes" rows="3" maxlength="1000" required placeholder="Reason for stock change"></textarea></label>
                        <button class="button button-secondary" type="submit">Record adjustment</button>
                    </form>
                @elseif (! $product->tracks_inventory)
                    <div class="empty-state compact"><strong>Stock tracking is disabled</strong><p>Enable it in product details to record stock changes.</p></div>
                @else
                    <div class="empty-state compact"><strong>Adjustment access required</strong><p>Your role can view stock but cannot change it.</p></div>
                @endif
            </section>
        @endif
    </div>
@endsection
