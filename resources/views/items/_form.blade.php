@php
    $unitValue = old('unit', $item->unit ?? 'pcs');
@endphp

<div class="row g-3">
    <div class="col-12">
        <label for="name" class="form-label">Item name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $item->name) }}" required
               class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Whole milk"
               data-ai-field="name">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="category_id" class="form-label">Category</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror"
                data-ai-field="category_id">
            <option value="">Uncategorised</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $item->category_id) === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <div class="form-text d-none" data-ai-category-hint></div>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="supplier_id" class="form-label">Supplier</label>
        <select id="supplier_id" name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
            <option value="">No supplier</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $item->supplier_id) === (string) $supplier->id)>
                    {{ $supplier->name }}
                </option>
            @endforeach
        </select>
        @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="quantity" class="form-label">Quantity</label>
        <input id="quantity" name="quantity" type="number" step="0.01" min="0"
               value="{{ old('quantity', $item->quantity) }}" required
               class="form-control @error('quantity') is-invalid @enderror">
        @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="unit" class="form-label">Unit</label>
        <input id="unit" name="unit" type="text" value="{{ $unitValue }}" required list="unit-options"
               class="form-control @error('unit') is-invalid @enderror" placeholder="kg, litre, pcs"
               data-ai-field="unit">
        <datalist id="unit-options">
            <option value="kg"><option value="g"><option value="litre"><option value="ml">
            <option value="bottle"><option value="pcs"><option value="pack">
        </datalist>
        @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="low_stock_level" class="form-label">Low stock level</label>
        <input id="low_stock_level" name="low_stock_level" type="number" step="0.01" min="0"
               value="{{ old('low_stock_level', $item->low_stock_level) }}" required
               class="form-control @error('low_stock_level') is-invalid @enderror">
        @error('low_stock_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Flag the item when quantity reaches this number.</div>
    </div>

    <div class="col-md-6">
        <label for="expiry_date" class="form-label">Expiry date <span class="text-muted fw-normal">(optional)</span></label>
        <input id="expiry_date" name="expiry_date" type="date"
               value="{{ old('expiry_date', $item->expiry_date?->format('Y-m-d')) }}"
               class="form-control @error('expiry_date') is-invalid @enderror"
               data-ai-field="expiry_date">
        @error('expiry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="notes" class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000"
                  class="form-control @error('notes') is-invalid @enderror"
                  placeholder="Brand, size, anything staff should know">{{ old('notes', $item->notes) }}</textarea>
        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="image" class="form-label">Photo <span class="text-muted fw-normal">(optional)</span></label>
        <input id="image" name="image" type="file" accept="image/*"
               class="form-control @error('image') is-invalid @enderror">
        @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror

        @if ($item->image_path)
            <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->name }}"
                 class="mt-2 rounded border" style="max-height:120px">
            <div class="form-text">Uploading a new photo replaces this one.</div>
        @endif
    </div>
</div>
