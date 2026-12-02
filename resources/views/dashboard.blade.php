<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">Total items</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $total }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">Low stock</p>
                    <p class="mt-1 text-3xl font-semibold text-orange-600">{{ $low }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">Expiring soon</p>
                    <p class="mt-1 text-3xl font-semibold text-amber-600">{{ $expiring }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">Expired</p>
                    <p class="mt-1 text-3xl font-semibold text-red-600">{{ $expired }}</p>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-semibold text-gray-900">Recently added</h3>
                        <a href="{{ route('items.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">View all items</a>
                    </div>

                    <table class="min-w-full divide-y divide-gray-200">
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($recent as $item)
                                <tr>
                                    <td class="py-3 text-sm font-medium text-gray-900">{{ $item->name }}</td>
                                    <td class="py-3 text-sm text-gray-500">{{ $item->quantity }} {{ $item->unit }}</td>
                                    <td class="py-3 text-sm text-gray-500 text-right">{{ $item->expiry_date?->format('d M Y') ?? 'No expiry' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="py-4 text-sm text-gray-500">No items yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
