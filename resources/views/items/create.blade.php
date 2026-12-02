@extends('layouts.admin')

@section('title', 'Add item')
@section('eyebrow', 'Inventory')

@section('content')
    <div class="panel p-3 p-lg-4" style="max-width:760px">
        <form method="POST" action="{{ route('items.store') }}">
            @csrf
            @include('items._form', ['item' => $item])

            <div class="d-flex align-items-center gap-3 mt-4">
                <button type="submit" class="btn btn-dark">Save item</button>
                <a href="{{ route('items.index') }}" class="text-muted text-decoration-none small">Cancel</a>
            </div>
        </form>
    </div>
@endsection
