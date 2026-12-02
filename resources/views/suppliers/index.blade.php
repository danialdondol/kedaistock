@extends('layouts.admin')

@section('title', 'Suppliers')
@section('eyebrow', 'Inventory')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-muted mb-0">Who delivers what.</p>
        <a href="{{ route('suppliers.create') }}" class="btn btn-dark btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Add supplier
        </a>
    </div>

    <div class="panel">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Contact</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Items</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="fw-semibold">{{ $supplier->name }}</td>
                            <td class="small">{{ $supplier->contact_name ?: '—' }}</td>
                            <td class="small">{{ $supplier->phone ?: '—' }}</td>
                            <td class="small">{{ $supplier->email ?: '—' }}</td>
                            <td><span class="badge text-bg-light">{{ $supplier->items_count }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-dark">Edit</a>

                                <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="d-inline"
                                      onsubmit="return confirm('Delete {{ $supplier->name }}? Its items will have no supplier.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <p class="text-muted mb-2">No suppliers yet.</p>
                                <a href="{{ route('suppliers.create') }}" class="btn btn-dark btn-sm">Add the first one</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
