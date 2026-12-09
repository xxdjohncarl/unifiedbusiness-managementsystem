@extends('layouts.app')

@section('title', 'Inventory')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">CATALOG &amp; STOCK</p>
            <h1>Inventory</h1>
            <p>Manage products and review on-hand quantities.</p>
        </div>
        @if (auth()->user()->hasPermission('inventory.manage'))
            <a class="button button-primary" href="{{ route('inventory.products.create') }}">＋ Add inventory</a>
        @endif
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">The requested action could not be completed.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="inventory-stats">
        <div><span>Catalog products</span><strong>{{ number_format($productCount) }}</strong></div>
        <div><span>Low stock items</span><strong>{{ number_format($lowStockCount) }}</strong></div>
        <div><span>Current view</span><strong>{{ $products->total() }}</strong></div>
    </section>

    <section class="panel inventory-panel">
        <form class="inventory-filters" method="GET" action="{{ route('inventory.products.index') }}">
            <label class="search-control">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search name, item code, or barcode">
            </label>
            <select name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryFilter === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="stock" aria-label="Filter by stock status">
                <option value="all" @selected($stockFilter === 'all')>All stock statuses</option>
                <option value="low" @selected($stockFilter === 'low')>Low stock</option>
                <option value="out" @selected($stockFilter === 'out')>Out of stock</option>
            </select>
            <button class="button button-secondary" type="submit">Apply filters</button>
            @if ($search !== '' || $stockFilter !== 'all' || $categoryFilter !== '')
                <a class="filter-reset" href="{{ route('inventory.products.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-scroll">
            <table class="data-table inventory-table">
                <thead>
                    <tr>
                        <th>Item code</th>
                        <th>Product photo</th>
                        <th>Product name</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Unit</th>
                        @if (auth()->user()->hasPermission('inventory.manage'))
                            <th>Cost price</th>
                        @endif
                        <th>Selling price</th>
                        <th>Stock status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>{{ $product->sku }}<small>{{ $product->barcode ?: 'No barcode' }}</small></td>
                            <td>
                                @if ($product->image_path)
                                    <img class="product-photo" src="{{ Storage::disk('public')->url($product->image_path) }}" alt="{{ $product->name }}">
                                @else
                                    <span class="product-photo-placeholder" aria-label="No product photo">—</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $product->name }}</strong>
                                <small>{{ $product->brand?->name ?? 'Unbranded' }}</small>
                                @unless ($product->is_active)
                                    <small><span class="status-badge status-inactive">Unavailable for sale</span></small>
                                @endunless
                            </td>
                            <td>{{ $product->category?->name ?? 'Uncategorized' }}</td>
                            <td>{{ $product->tracks_inventory ? number_format((float) $product->stock_on_hand, 3) : '—' }}</td>
                            <td>{{ $product->unit->abbreviation }}</td>
                            @if (auth()->user()->hasPermission('inventory.manage'))
                                <td>₱{{ number_format((float) $product->purchase_price, 2) }}</td>
                            @endif
                            <td>₱{{ number_format((float) $product->selling_price, 2) }}</td>
                            <td>
                                @if (! $product->tracks_inventory)
                                    <span class="status-badge status-inactive">Not tracked</span>
                                @elseif ((float) $product->stock_on_hand <= 0)
                                    <span class="stock-badge stock-out">Out of Stock</span>
                                @elseif ((float) $product->stock_on_hand <= (float) $product->reorder_level)
                                    <span class="stock-badge stock-low">Low Stock</span>
                                @else
                                    <span class="stock-badge stock-ok">In Stock</span>
                                @endif
                            </td>
                            <td>
                                <div class="inventory-actions">
                                    <a class="table-action" href="{{ route('inventory.products.show', $product) }}">View</a>
                                    @if (auth()->user()->hasPermission('inventory.manage'))
                                        <a class="table-action" href="{{ route('inventory.products.edit', $product) }}">Edit</a>
                                        <form method="POST" action="{{ route('inventory.products.destroy', $product) }}" onsubmit="return confirm('Delete this product? Products with stock or transaction history cannot be deleted.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="table-action table-action-danger" type="submit">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="{{ auth()->user()->hasPermission('inventory.manage') ? 10 : 9 }}">No products match these filters. Add a product to begin tracking inventory.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <nav class="pagination-wrap" aria-label="Product pages">
                @if ($products->onFirstPage())
                    <span class="page-button is-muted">Previous</span>
                @else
                    <a class="page-button" href="{{ $products->previousPageUrl() }}">Previous</a>
                @endif
                <span class="page-count">Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>
                @if ($products->hasMorePages())
                    <a class="page-button" href="{{ $products->nextPageUrl() }}">Next</a>
                @else
                    <span class="page-button is-muted">Next</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
