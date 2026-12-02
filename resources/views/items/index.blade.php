@extends('layouts.admin')

@section('title', 'Items')
@section('eyebrow', 'Inventory')

@section('content')
    <div class="panel p-3 p-lg-4 mb-3">
        <form method="GET" action="{{ route('items.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="q" class="form-label">Search</label>
                <input id="q" type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Item name">
            </div>

            <div class="col-6 col-md-2">
                <label for="category" class="form-label">Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">All</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->id }}" @selected((string) $category === (string) $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="supplier" class="form-label">Supplier</label>
                <select id="supplier" name="supplier" class="form-select">
                    <option value="">All</option>
                    @foreach ($suppliers as $option)
                        <option value="{{ $option->id }}" @selected((string) $supplier === (string) $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    <option value="ok" @selected($status === 'ok')>OK</option>
                    <option value="low" @selected($status === 'low')>Low stock</option>
                    <option value="expiring" @selected($status === 'expiring')>Expiring soon</option>
                    <option value="expired" @selected($status === 'expired')>Expired</option>
                </select>
            </div>

            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                @if ($q || $status || $category || $supplier)
                    <a href="{{ route('items.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 p-lg-4 pb-2">
            <div>
                <h2 class="h6 fw-bold mb-0">{{ $items->count() }} {{ Str::plural('item', $items->count()) }}</h2>
                <p class="text-muted small mb-0">Quantities update when you record a stock movement.</p>
            </div>
            <a href="{{ route('items.create') }}" class="btn btn-dark btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add item
            </a>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>Quantity</th>
                        <th>Low level</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $item->name }}</div>
                                <div class="text-muted small">per {{ $item->unit }}</div>
                            </td>
                            <td class="small">{{ $item->category?->name ?? '—' }}</td>
                            <td class="small">{{ $item->supplier?->name ?? '—' }}</td>
                            <td class="fw-semibold">{{ (float) $item->quantity }} <span class="text-muted fw-normal small">{{ $item->unit }}</span></td>
                            <td class="text-muted small">{{ (float) $item->low_stock_level }} {{ $item->unit }}</td>
                            <td class="small">{{ $item->expiry_date?->format('d M Y') ?? '—' }}</td>
                            <td>@include('partials.status-badge', ['item' => $item])</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-outline-dark">Edit</a>

                                <form method="POST" action="{{ route('items.destroy', $item) }}" class="d-inline"
                                      onsubmit="return confirm('Delete {{ $item->name }}? Its stock history will be deleted too.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <p class="text-muted mb-2">No items match these filters.</p>
                                <a href="{{ route('items.create') }}" class="btn btn-dark btn-sm">Add your first item</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
