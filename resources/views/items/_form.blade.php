<div class="space-y-4">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Item name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $item->name) }}" required
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="quantity" class="block text-sm font-medium text-gray-700">Quantity</label>
            <input id="quantity" name="quantity" type="number" step="0.01" min="0"
                   value="{{ old('quantity', $item->quantity) }}" required
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            @error('quantity') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="unit" class="block text-sm font-medium text-gray-700">Unit</label>
            <input id="unit" name="unit" type="text" value="{{ old('unit', $item->unit ?? 'pcs') }}" required
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            @error('unit') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="low_stock_level" class="block text-sm font-medium text-gray-700">Low stock level</label>
            <input id="low_stock_level" name="low_stock_level" type="number" step="0.01" min="0"
                   value="{{ old('low_stock_level', $item->low_stock_level) }}" required
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            @error('low_stock_level') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="expiry_date" class="block text-sm font-medium text-gray-700">Expiry date <span class="text-gray-400">(optional)</span></label>
        <input id="expiry_date" name="expiry_date" type="date"
               value="{{ old('expiry_date', $item->expiry_date?->format('Y-m-d')) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        @error('expiry_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
