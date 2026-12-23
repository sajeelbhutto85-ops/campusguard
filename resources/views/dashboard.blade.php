<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Dashboard') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ([
                    ['label' => 'Posted items', 'count' => $myItemsCount],
                    ['label' => 'Submitted claims', 'count' => $myClaimsCount],
                    ['label' => 'Incoming claims', 'count' => $incomingClaimsCount],
                ] as $stat)
                    <div class="rounded-lg bg-white p-5 shadow">
                        <p class="text-sm font-medium text-gray-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $stat['count'] }}</p>
                    </div>
                @endforeach
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow">
                <div class="flex items-center justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-gray-900">My Posted Items</h3>
                        <p class="text-sm text-gray-500">Your latest item reports.</p>
                    </div>
                    <a href="{{ route('items.create') }}" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Report item</a>
                </div>
                @if ($myItems->isEmpty())
                    <p class="p-5 text-sm text-gray-600">You have not posted any items yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <tr><th class="px-5 py-3">Item</th><th class="px-5 py-3">Category</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($myItems as $item)
                                    <tr>
                                        <td class="whitespace-nowrap px-5 py-3 font-medium text-gray-900">{{ $item->title }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ $item->category->name }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ ucfirst($item->type) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ ucfirst($item->status) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right"><a href="{{ route('items.show', $item) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">View</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h3 class="font-semibold text-gray-900">My Submitted Claims</h3>
                    <p class="text-sm text-gray-500">Track the status of your claims.</p>
                </div>
                @if ($myClaims->isEmpty())
                    <p class="p-5 text-sm text-gray-600">You have not submitted any claims yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <tr><th class="px-5 py-3">Item</th><th class="px-5 py-3">Submitted</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($myClaims as $claim)
                                    <tr>
                                        <td class="whitespace-nowrap px-5 py-3 font-medium text-gray-900">{{ $claim->item->title }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ $claim->created_at->format('M j, Y') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ ucfirst($claim->status) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right"><a href="{{ route('items.show', $claim->item) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">View item</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h3 class="font-semibold text-gray-900">Incoming Claims</h3>
                    <p class="text-sm text-gray-500">Claims submitted for items you posted.</p>
                </div>
                @if ($incomingClaims->isEmpty())
                    <p class="p-5 text-sm text-gray-600">No one has claimed your items yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <tr><th class="px-5 py-3">Item</th><th class="px-5 py-3">Claimant</th><th class="px-5 py-3">Submitted</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($incomingClaims as $claim)
                                    <tr>
                                        <td class="whitespace-nowrap px-5 py-3 font-medium text-gray-900">{{ $claim->item->title }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ $claim->claimant->name }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ $claim->created_at->format('M j, Y') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-gray-600">{{ ucfirst($claim->status) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right"><a href="{{ route('items.show', $claim->item) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">Review</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
