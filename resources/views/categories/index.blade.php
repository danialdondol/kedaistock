@extends('layouts.admin')

@section('title', 'Categories')
@section('eyebrow', 'Inventory')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-muted mb-0">Group items so the list stays readable.</p>
        <a href="{{ route('categories.create') }}" class="btn btn-dark btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Add category
        </a>
    </div>

    <div class="panel">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Items</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td class="text-muted small">{{ $category->description ?: '—' }}</td>
                            <td><span class="badge text-bg-light">{{ $category->items_count }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-outline-dark">Edit</a>

                                <form method="POST" action="{{ route('categories.destroy', $category) }}" class="d-inline"
                                      onsubmit="return confirm('Delete {{ $category->name }}? Its items will become uncategorised.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <p class="text-muted mb-2">No categories yet.</p>
                                <a href="{{ route('categories.create') }}" class="btn btn-dark btn-sm">Add the first one</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
