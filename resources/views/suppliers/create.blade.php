@extends('layouts.admin')

@section('title', 'Add supplier')
@section('eyebrow', 'Inventory')

@section('content')
    <div class="panel p-3 p-lg-4" style="max-width:680px">
        <form method="POST" action="{{ route('suppliers.store') }}">
            @csrf
            @include('suppliers._form', ['supplier' => $supplier])

            <div class="d-flex align-items-center gap-3 mt-4">
                <button type="submit" class="btn btn-dark">Save supplier</button>
                <a href="{{ route('suppliers.index') }}" class="text-muted text-decoration-none small">Cancel</a>
            </div>
        </form>
    </div>
@endsection
