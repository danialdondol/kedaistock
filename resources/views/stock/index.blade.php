@extends('layouts.admin')

@section('title', 'Stock log')
@section('eyebrow', 'Movements')

@section('content')
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="panel p-3 p-lg-4">
                <h2 class="h6 fw-bold mb-1">Record a movement</h2>
                <p class="text-muted small mb-3">Stock in adds to the quantity. Stock out subtracts.</p>

                <form method="POST" action="{{ route('stock.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="item_id" class="form-label">Item</label>
                        <select id="item_id" name="item_id" class="form-select @error('item_id') is-invalid @enderror" required>
                            <option value="">Choose an item…</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected((string) old('item_id') === (string) $item->id)>
                                    {{ $item->name }} — {{ (float) $item->quantity }} {{ $item->unit }} left
                                </option>
                            @endforeach
                        </select>
                        @error('item_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="type" class="form-label">Type</label>
                            <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
                                <option value="in" @selected(old('type') === 'in')>Stock in</option>
                                <option value="out" @selected(old('type') === 'out')>Stock out</option>
                            </select>
                            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-6">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input id="quantity" name="quantity" type="number" step="0.01" min="0.01"
                                   value="{{ old('quantity') }}" required
                                   class="form-control @error('quantity') is-invalid @enderror">
                            @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="note" class="form-label">Note <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="note" name="note" type="text" value="{{ old('note') }}" maxlength="255"
                               class="form-control @error('note') is-invalid @enderror" placeholder="Delivery, morning service…">
                        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn btn-dark w-100">Record movement</button>
                </form>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="panel h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 p-lg-4 pb-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">History</h2>
                        <p class="text-muted small mb-0">{{ $movements->total() }} movements recorded.</p>
                    </div>

                    <form method="GET" action="{{ route('stock.index') }}" class="d-flex gap-2">
                        <select name="item" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All items</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected((string) $selectedItem === (string) $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                        @if ($selectedItem)
                            <a href="{{ route('stock.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                        @endif
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Quantity</th>
                                <th>By</th>
                                <th>Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movements as $movement)
                                <tr>
                                    <td class="small text-muted">{{ $movement->created_at->format('d M, H:i') }}</td>
                                    <td class="small fw-semibold">
                                        {{ $movement->item?->name ?? 'Deleted item' }}
                                        @if ($movement->purchase_order_id)
                                            <a href="{{ route('purchase-orders.show', $movement->purchase_order_id) }}"
                                               class="d-block text-decoration-none" style="font-size:.72rem">
                                                {{ $movement->purchaseOrder?->po_number ?? 'View PO' }} →
                                            </a>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($movement->type === 'in')
                                            <span class="badge rounded-pill" style="background:#dcfce7;color:#166534">Stock in</span>
                                        @else
                                            <span class="badge rounded-pill" style="background:#fee2e2;color:#991b1b">Stock out</span>
                                        @endif
                                    </td>
                                    <td class="small fw-semibold" style="color:{{ $movement->type === 'in' ? '#166534' : '#991b1b' }}">
                                        {{ $movement->type === 'in' ? '+' : '−' }}{{ (float) $movement->quantity }}
                                    </td>
                                    <td class="small">{{ $movement->user?->name ?? 'System' }}</td>
                                    <td class="small text-muted">{{ $movement->note ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">No movements yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($movements->hasPages())
                    <div class="p-3 border-top">
                        {{ $movements->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
