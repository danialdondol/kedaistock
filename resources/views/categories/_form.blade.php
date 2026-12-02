<div class="row g-3">
    <div class="col-12">
        <label for="name" class="form-label">Category name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required
               class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Dairy">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Description <span class="text-muted fw-normal">(optional)</span></label>
        <textarea id="description" name="description" rows="3"
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="What belongs in this category?">{{ old('description', $category->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
