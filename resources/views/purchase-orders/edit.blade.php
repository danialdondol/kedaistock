@extends('layouts.admin')

@section('title', 'Edit '.$order->po_number)
@section('eyebrow', 'Purchase order')

@section('content')
    <div class="panel p-3 p-lg-4" style="max-width:860px">
        <p class="text-muted small">Set a quantity to 0 to remove a line. A draft with no lines left is deleted.</p>

        <form method="POST" action="{{ route('purchase-orders.update', $order) }}">
            @csrf
            @method('PUT')

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Unit</th>
                            <th style="width:180px">Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->lines as $line)
                            <tr>
                                <td class="fw-semibold">{{ $line->item?->name ?? 'Deleted item' }}</td>
                                <td class="small">{{ $line->item?->unit ?? '—' }}</td>
                                <td>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                           name="lines[{{ $line->id }}][quantity]"
                                           value="{{ old('lines.'.$line->id.'.quantity', (float) $line->quantity_ordered) }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                <label for="notes" class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000"
                          class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $order->notes) }}</textarea>
                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="d-flex align-items-center gap-3 mt-4">
                <button type="submit" class="btn btn-dark">Save draft</button>
                <a href="{{ route('purchase-orders.show', $order) }}" class="text-muted text-decoration-none small">Cancel</a>
            </div>
        </form>
    </div>
@endsection
