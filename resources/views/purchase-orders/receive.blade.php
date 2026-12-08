@extends('layouts.admin')

@section('title', 'Receive '.$order->po_number)
@section('eyebrow', 'Purchase order')

@section('content')
    <div class="panel p-3 p-lg-4" style="max-width:860px">
        <p class="text-muted small">
            Enter how much actually arrived. Each quantity is added to stock and linked to this order.
            Leave a line at 0 for anything that did not arrive.
        </p>

        <form method="POST" action="{{ route('purchase-orders.receive', $order) }}">
            @csrf

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>In stock now</th>
                            <th class="text-end">Ordered</th>
                            <th style="width:180px">Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->lines as $line)
                            <tr>
                                <td class="fw-semibold">{{ $line->item?->name ?? 'Deleted item' }}</td>
                                <td class="small text-muted">
                                    {{ (float) ($line->item?->quantity ?? 0) }} {{ $line->item?->unit }}
                                </td>
                                <td class="text-end">{{ (float) $line->quantity_ordered }}</td>
                                <td>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                           name="received[{{ $line->id }}]"
                                           value="{{ old('received.'.$line->id, (float) $line->quantity_ordered) }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex align-items-center gap-3 mt-4">
                <button type="submit" class="btn btn-dark">Receive and update stock</button>
                <a href="{{ route('purchase-orders.show', $order) }}" class="text-muted text-decoration-none small">Cancel</a>
            </div>
        </form>
    </div>
@endsection
