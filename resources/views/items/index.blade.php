<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Stock items') }}
            </h2>

            <a href="{{ route('items.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                Add item
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <form method="GET" action="{{ route('items.index') }}" class="flex flex-wrap gap-3 mb-6">
                        <input type="text" name="q" value="{{ $q }}" placeholder="Search by name"
                               class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">

                        <select name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <option value="">All statuses</option>
                            <option value="ok" @selected($status === 'ok')>OK</option>
                            <option value="low" @selected($status === 'low')>Low stock</option>
                            <option value="expiring" @selected($status === 'expiring')>Expiring soon</option>
                            <option value="expired" @selected($status === 'expired')>Expired</option>
                        </select>

                        <button type="submit"
                                class="px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">
                            Filter
                        </button>

                        @if ($q || $status)
                            <a href="{{ route('items.index') }}" class="px-4 py-2 text-xs font-semibold text-gray-600 uppercase tracking-widest hover:text-gray-900">
                                Clear
                            </a>
                        @endif
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Low level</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($items as $item)
                                    <tr>
                                        <td class="px-3 py-4 text-sm font-medium text-gray-900">{{ $item->name }}</td>
                                        <td class="px-3 py-4 text-sm text-gray-700">{{ $item->quantity }} {{ $item->unit }}</td>
                                        <td class="px-3 py-4 text-sm text-gray-500">{{ $item->low_stock_level }} {{ $item->unit }}</td>
                                        <td class="px-3 py-4 text-sm text-gray-500">
                                            {{ $item->expiry_date?->format('d M Y') ?? '—' }}
                                        </td>
                                        <td class="px-3 py-4 text-sm">
                                            @php
                                                $badge = match ($item->status) {
                                                    'expired' => 'bg-red-100 text-red-800',
                                                    'expiring' => 'bg-amber-100 text-amber-800',
                                                    'low' => 'bg-orange-100 text-orange-800',
                                                    default => 'bg-green-100 text-green-800',
                                                };
                                                $label = match ($item->status) {
                                                    'expired' => 'Expired',
                                                    'expiring' => 'Expiring soon',
                                                    'low' => 'Low stock',
                                                    default => 'OK',
                                                };
                                            @endphp
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge }}">
                                                {{ $label }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-4 text-sm text-right whitespace-nowrap">
                                            <a href="{{ route('items.edit', $item) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>

                                            <form method="POST" action="{{ route('items.destroy', $item) }}" class="inline"
                                                  onsubmit="return confirm('Delete {{ $item->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="ms-3 text-red-600 hover:text-red-900">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-3 py-8 text-center text-sm text-gray-500">
                                            No items found. <a href="{{ route('items.create') }}" class="text-indigo-600">Add your first item</a>.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
