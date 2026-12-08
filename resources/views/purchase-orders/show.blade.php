@extends('layouts.admin')

@section('title', $order->po_number)
@section('eyebrow', 'Purchase order')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h2 class="h4 fw-bold mb-0">{{ $order->po_number }}</h2>
                @include('partials.status-badge', ['status' => $order->status])
            </div>
            <p class="text-muted mb-0 small">
                {{ $order->supplier->name }} · created {{ $order->created_at->format('d M Y, H:i') }}
                @if ($order->creator) by {{ $order->creator->name }} @endif
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('purchase-orders.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
            <a href="{{ route('purchase-orders.pdf', $order) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-printer me-1"></i> Print / PDF
            </a>

            @if ($order->isDraft())
                <a href="{{ route('purchase-orders.edit', $order) }}" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit draft
                </a>
                <form method="POST" action="{{ route('purchase-orders.approve', $order) }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-dark btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Approve
                    </button>
                </form>
                <form method="POST" action="{{ route('purchase-orders.destroy', $order) }}" class="d-inline"
                      onsubmit="return confirm('Delete this draft?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                </form>
            @endif

            @if ($order->isApproved())
                <a href="{{ route('purchase-orders.receive-form', $order) }}" class="btn btn-dark btn-sm">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Receive delivery
                </a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="panel">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Unit</th>
                                <th class="text-end">Ordered</th>
                                <th class="text-end">Received</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->lines as $line)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $line->item?->name ?? 'Deleted item' }}</div>
                                        @if ($line->item?->category)
                                            <div class="text-muted small">{{ $line->item->category->name }}</div>
                                        @endif
                                    </td>
                                    <td class="small">{{ $line->item?->unit ?? '—' }}</td>
                                    <td class="text-end fw-semibold">{{ (float) $line->quantity_ordered }}</td>
                                    <td class="text-end small">
                                        {{ $line->quantity_received === null ? '—' : (float) $line->quantity_received }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($order->notes)
                    <div class="p-3 border-top">
                        <div class="text-muted small text-uppercase" style="letter-spacing:.06em">Notes</div>
                        <p class="mb-0 small">{{ $order->notes }}</p>
                    </div>
                @endif
            </div>

            @if ($order->movements->isNotEmpty())
                <div class="panel mt-4">
                    <div class="p-3 p-lg-4 pb-0">
                        <h3 class="h6 fw-bold mb-0">Stock received from this order</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Quantity</th>
                                    <th>By</th>
                                    <th>When</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->movements as $movement)
                                    <tr>
                                        <td class="small fw-semibold">{{ $movement->item?->name ?? 'Deleted item' }}</td>
                                        <td class="small" style="color:#166534">+{{ (float) $movement->quantity }}</td>
                                        <td class="small">{{ $movement->user?->name ?? 'System' }}</td>
                                        <td class="small text-muted">{{ $movement->created_at->format('d M Y, H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="panel p-3 p-lg-4">
                <h3 class="h6 fw-bold mb-3">Supplier</h3>
                <div class="fw-semibold">{{ $order->supplier->name }}</div>
                @if ($order->supplier->contact_name)
                    <div class="small text-muted">{{ $order->supplier->contact_name }}</div>
                @endif
                @if ($order->supplier->phone)
                    <div class="small">{{ $order->supplier->phone }}</div>
                @endif
                @if ($order->supplier->email)
                    <div class="small">{{ $order->supplier->email }}</div>
                @endif

                <hr>

                <h3 class="h6 fw-bold mb-3">History</h3>
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">Created</dt>
                    <dd class="col-7 mb-2">{{ $order->created_at->format('d M Y, H:i') }}{{ $order->creator ? ' · '.$order->creator->name : '' }}</dd>

                    <dt class="col-5 text-muted fw-normal">Approved</dt>
                    <dd class="col-7 mb-2">
                        {{ $order->approved_at ? $order->approved_at->format('d M Y, H:i').($order->approver ? ' · '.$order->approver->name : '') : 'Not yet' }}
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Received</dt>
                    <dd class="col-7 mb-0">
                        {{ $order->received_at ? $order->received_at->format('d M Y, H:i').($order->receiver ? ' · '.$order->receiver->name : '') : 'Not yet' }}
                    </dd>
                </dl>
            </div>
        </div>
    </div>
@endsection
