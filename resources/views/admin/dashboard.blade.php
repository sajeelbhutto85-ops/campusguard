<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Admin Panel</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <section class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                @foreach ([
                    ['label' => 'Users', 'count' => $stats['users']],
                    ['label' => 'Items', 'count' => $stats['items']],
                    ['label' => 'Open items', 'count' => $stats['openItems']],
                    ['label' => 'Resolved items', 'count' => $stats['resolvedItems']],
                    ['label' => 'Pending claims', 'count' => $stats['pendingClaims']],
                    ['label' => 'Disputed claims', 'count' => $stats['disputedClaims']],
                ] as $stat)
                    <div class="rounded-lg bg-white p-4 shadow">
                        <p class="text-sm font-medium text-gray-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $stat['count'] }}</p>
                    </div>
                @endforeach
            </section>

            <section class="space-y-4 rounded-lg bg-white p-5 shadow">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Moderate Items</h3>
                    <p class="text-sm text-gray-500">Hide, reopen, resolve, or remove an item report.</p>
                </div>
                @if ($items->isEmpty())
                    <p class="text-sm text-gray-600">There are no item reports.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <tr><th class="px-4 py-3">Item</th><th class="px-4 py-3">Reporter</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Moderation</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($items as $item)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <a href="{{ route('items.show', $item) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ $item->title }}</a>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $item->user->name }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ ucfirst($item->status) }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <form method="POST" action="{{ route('admin.items.update-status', $item) }}" class="flex flex-wrap gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" required class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                        <option value="" disabled @selected(! in_array($item->status, ['open', 'hidden', 'resolved'], true))>Choose status</option>
                                                        @foreach (['open' => 'Open', 'hidden' => 'Hidden', 'resolved' => 'Resolved'] as $status => $label)
                                                            <option value="{{ $status }}" @selected($item->status === $status)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Save</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.items.destroy', $item) }}" onsubmit="return confirm('Delete this item and its claims?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-md bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $items->links() }}
                @endif
            </section>

            <section class="space-y-4 rounded-lg bg-white p-5 shadow">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Review Claims</h3>
                    <p class="text-sm text-gray-500">Pending and disputed claims are listed first.</p>
                </div>
                @if ($claims->isEmpty())
                    <p class="text-sm text-gray-600">There are no claims to review.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <tr><th class="px-4 py-3">Item</th><th class="px-4 py-3">Claimant</th><th class="px-4 py-3">Proof</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Decision</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($claims as $claim)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <a href="{{ route('items.show', $claim->item) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ $claim->item->title }}</a>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $claim->claimant->name }}</td>
                                        <td class="max-w-sm px-4 py-3 text-gray-600">{{ \Illuminate\Support\Str::limit($claim->proof_answer, 120) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ ucfirst($claim->status) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            @if (in_array($claim->status, ['pending', 'disputed'], true))
                                                <div class="flex gap-2">
                                                    @foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $decision => $label)
                                                        <form method="POST" action="{{ route('admin.claims.update-status', $claim) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="{{ $decision }}">
                                                            <button type="submit" class="rounded-md px-3 py-2 text-xs font-semibold {{ $decision === 'approved' ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-red-600 text-white hover:bg-red-700' }}">{{ $label }}</button>
                                                        </form>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-gray-500">Reviewed</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $claims->links() }}
                @endif
            </section>

            <section class="space-y-4 rounded-lg bg-white p-5 shadow">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
                    <p class="text-sm text-gray-500">Latest user and moderation actions.</p>
                </div>
                @if ($activityLogs->isEmpty())
                    <p class="text-sm text-gray-600">No activity has been recorded.</p>
                @else
                    <ol class="divide-y divide-gray-100">
                        @foreach ($activityLogs as $activityLog)
                            <li class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $activityLog->details ?: $activityLog->action }}</p>
                                    <p class="text-sm text-gray-500">{{ $activityLog->user?->name ?? 'Former user' }} · {{ $activityLog->action }}</p>
                                </div>
                                <time class="text-sm text-gray-500">{{ $activityLog->created_at->format('M j, Y g:i A') }}</time>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
