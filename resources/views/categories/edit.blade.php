@extends('layouts.admin')

@section('title', 'Edit category')
@section('eyebrow', 'Inventory')

@section('content')
    <div class="panel p-3 p-lg-4" style="max-width:620px">
        <form method="POST" action="{{ route('categories.update', $category) }}">
            @csrf
            @method('PUT')
            @include('categories._form', ['category' => $category])

            <div class="d-flex align-items-center gap-3 mt-4">
                <button type="submit" class="btn btn-dark">Save changes</button>
                <a href="{{ route('categories.index') }}" class="text-muted text-decoration-none small">Cancel</a>
            </div>
        </form>
    </div>
@endsection
