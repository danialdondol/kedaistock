<div class="row g-3">
    <div class="col-12">
        <label for="name" class="form-label">Supplier name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $supplier->name) }}" required
               class="form-control @error('name') is-invalid @enderror" placeholder="e.g. FreshFarm Dairy">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="contact_name" class="form-label">Contact person <span class="text-muted fw-normal">(optional)</span></label>
        <input id="contact_name" name="contact_name" type="text" value="{{ old('contact_name', $supplier->contact_name) }}"
               class="form-control @error('contact_name') is-invalid @enderror">
        @error('contact_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="phone" class="form-label">Phone <span class="text-muted fw-normal">(optional)</span></label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $supplier->phone) }}"
               class="form-control @error('phone') is-invalid @enderror" placeholder="03-1234 5678">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="email" class="form-label">Email <span class="text-muted fw-normal">(optional)</span></label>
        <input id="email" name="email" type="email" value="{{ old('email', $supplier->email) }}"
               class="form-control @error('email') is-invalid @enderror" placeholder="orders@example.com">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
