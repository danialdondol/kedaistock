@extends('layouts.admin')

@section('title', 'Purchase orders')
@section('eyebrow', 'Reordering')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-muted mb-0">The reorder sheet — one order per supplier, from Draft to Received.</p>

        <form method="POST" action="{{ route('purchase-orders.generate') }}"
              onsubmit="return confirm('Create draft purchase orders from the items that need reordering?')">
            @csrf
            <button type="submit" class="btn btn-dark btn-sm">
                <i class="bi bi-magic me-1"></i> Generate purchase orders
            </button>
        </form>
    </div>

    <div class="panel p-3 p-lg-4 mb-3">
        <form method="GET" action="{{ route('purchase-orders.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    @foreach (\App\Models\PurchaseOrder::STATUSES as $option)
                        <option value="{{ $option }}" @selected($statusFilter === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4">
                <label for="supplier" class="form-label">Supplier</label>
                <select id="supplier" name="supplier" class="form-select">
                    <option value="">All</option>
                    @foreach ($suppliers as $option)
                        <option value="{{ $option->id }}" @selected((string) $supplierFilter === (string) $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                @if ($statusFilter || $supplierFilter)
                    <a href="{{ route('purchase-orders.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>PO number</th>
                        <th>Supplier</th>
                        <th>Status</th>
                        <th>Lines</th>
                        <th>Created</th>
                        <th class="text-end">Open</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="fw-semibold">{{ $order->po_number }}</td>
                            <td class="small">{{ $order->supplier->name }}</td>
                            <td>@include('partials.status-badge', ['status' => $order->status])</td>
                            <td><span class="badge text-bg-light">{{ $order->lines_count }}</span></td>
                            <td class="small text-muted">{{ $order->created_at->format('d M Y, H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('purchase-orders.show', $order) }}" class="btn btn-sm btn-outline-dark">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <p class="text-muted mb-2">No purchase orders yet.</p>
                                <a href="{{ route('purchase-orders.index') }}#"
                                   onclick="event.preventDefault(); document.querySelector('form[action=\'{{ route('purchase-orders.generate') }}\']').requestSubmit();"
                                   class="btn btn-dark btn-sm">Generate from low stock</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="p-3 border-top">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
