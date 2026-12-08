@extends('layouts.admin')

@section('title', 'Dashboard')
@section('eyebrow', 'Overview')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <p class="text-muted mb-0">Here is the pantry right now.</p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('items.create') }}" class="btn btn-dark btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add item
            </a>
            <a href="{{ route('stock.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-arrow-left-right me-1"></i> Record movement
            </a>
            <form method="POST" action="{{ route('purchase-orders.generate') }}" class="d-inline"
                  onsubmit="return confirm('Create draft purchase orders from the items that need reordering?')">
                @csrf
                <button type="submit" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-magic me-1"></i> Generate purchase orders
                </button>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="stat-card p-3 p-lg-4 h-100">
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <div class="text-muted small">Total items</div>
                        <div class="display-6 fw-bold lh-1 mt-2">{{ $total }}</div>
                    </div>
                    <div class="stat-icon" style="background:#eef2ff;color:#3730a3"><i class="bi bi-box-seam"></i></div>
                </div>
                <div class="text-muted small mt-3">{{ $categories }} categories · {{ $suppliers }} suppliers</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card p-3 p-lg-4 h-100">
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <div class="text-muted small">Low stock</div>
                        <div class="display-6 fw-bold lh-1 mt-2" style="color:#9a3412">{{ $low }}</div>
                    </div>
                    <div class="stat-icon" style="background:#ffedd5;color:#9a3412"><i class="bi bi-arrow-down-circle"></i></div>
                </div>
                <div class="text-muted small mt-3">At or below reorder level</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card p-3 p-lg-4 h-100">
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <div class="text-muted small">Expiring soon</div>
                        <div class="display-6 fw-bold lh-1 mt-2" style="color:#92400e">{{ $expiring }}</div>
                    </div>
                    <div class="stat-icon" style="background:#fef3c7;color:#92400e"><i class="bi bi-hourglass-split"></i></div>
                </div>
                <div class="text-muted small mt-3">Within the next 7 days</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card p-3 p-lg-4 h-100">
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <div class="text-muted small">Expired</div>
                        <div class="display-6 fw-bold lh-1 mt-2" style="color:#991b1b">{{ $expired }}</div>
                    </div>
                    <div class="stat-icon" style="background:#fee2e2;color:#991b1b"><i class="bi bi-x-octagon"></i></div>
                </div>
                <div class="text-muted small mt-3">{{ $ok }} items are fine</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="panel h-100">
                <div class="d-flex justify-content-between align-items-center p-3 p-lg-4 pb-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Needs attention</h2>
                        <p class="text-muted small mb-0">Expired first, then expiring, then low stock.</p>
                    </div>
                    <a href="{{ route('items.index') }}" class="small text-decoration-none">All items →</a>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($needsAttention as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        <div class="text-muted small">{{ $item->supplier?->name ?? 'No supplier' }}</div>
                                    </td>
                                    <td class="text-muted small">{{ $item->category?->name ?? '—' }}</td>
                                    <td class="small">{{ (float) $item->quantity }} {{ $item->unit }}</td>
                                    <td>@include('partials.status-badge', ['item' => $item])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted small py-4">
                                        Everything is fine. Nothing needs attention.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="panel h-100">
                <div class="d-flex justify-content-between align-items-center p-3 p-lg-4 pb-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Recent movements</h2>
                        <p class="text-muted small mb-0">Latest stock in and out.</p>
                    </div>
                    <a href="{{ route('stock.index') }}" class="small text-decoration-none">Full log →</a>
                </div>

                <div class="px-3 px-lg-4 pb-3">
                    @forelse ($movements as $movement)
                        <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                            <div class="stat-icon" style="width:36px;height:36px;font-size:.95rem;background:{{ $movement->type === 'in' ? '#dcfce7' : '#fee2e2' }};color:{{ $movement->type === 'in' ? '#166534' : '#991b1b' }}">
                                <i class="bi {{ $movement->type === 'in' ? 'bi-arrow-down-left' : 'bi-arrow-up-right' }}"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small fw-semibold">{{ $movement->item?->name ?? 'Deleted item' }}</div>
                                <div class="text-muted" style="font-size:.75rem">
                                    {{ $movement->user?->name ?? 'System' }} · {{ $movement->created_at->diffForHumans() }}
                                </div>
                            </div>
                            <div class="small fw-semibold" style="color:{{ $movement->type === 'in' ? '#166534' : '#991b1b' }}">
                                {{ $movement->type === 'in' ? '+' : '−' }}{{ (float) $movement->quantity }}
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0 py-3">No movements yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
