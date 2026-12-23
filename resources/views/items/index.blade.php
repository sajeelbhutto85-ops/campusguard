<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Lost &amp; Found</h2>
            @auth
                <a href="{{ route('items.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Report an item
                </a>
            @endauth
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="GET" action="{{ route('items.index') }}" class="grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow sm:grid-cols-2 lg:grid-cols-5">
                <label class="block lg:col-span-2">
                    <span class="text-sm font-medium text-gray-700">Search</span>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Title, description, or location" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">Type</span>
                    <select name="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All types</option>
                        <option value="lost" @selected(request('type') === 'lost')>Lost</option>
                        <option value="found" @selected(request('type') === 'found')>Found</option>
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">Category</span>
                    <select name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">Status</span>
                    <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All visible statuses</option>
                        <option value="open" @selected(request('status') === 'open')>Open</option>
                        <option value="claimed" @selected(request('status') === 'claimed')>Claimed</option>
                        <option value="resolved" @selected(request('status') === 'resolved')>Resolved</option>
                        @can('viewAny', \App\Models\Item::class)
                            <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
                        @endcan
                    </select>
                </label>
                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Apply filters</button>
                    <a href="{{ route('items.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Clear</a>
                </div>
            </form>

            @if ($items->isEmpty())
                <div class="rounded-lg bg-white p-8 text-center text-gray-600 shadow">No items match these filters.</div>
            @else
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        <article class="overflow-hidden rounded-lg bg-white shadow">
                            @if ($item->image_path)
                                <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->title }}" class="h-48 w-full object-cover">
                            @else
                                <div class="flex h-48 items-center justify-center bg-gray-100 text-gray-400">No image</div>
                            @endif
                            <div class="space-y-3 p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-lg font-semibold text-gray-900">{{ $item->title }}</h3>
                                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $item->type === 'lost' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                        {{ ucfirst($item->type) }}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600">{{ \Illuminate\Support\Str::limit($item->description, 120) }}</p>
                                <dl class="space-y-1 text-sm text-gray-500">
                                    <div><dt class="inline font-medium">Category:</dt> <dd class="inline">{{ $item->category->name }}</dd></div>
                                    <div><dt class="inline font-medium">Location:</dt> <dd class="inline">{{ $item->location }}</dd></div>
                                    <div><dt class="inline font-medium">Date:</dt> <dd class="inline">{{ $item->incident_date->format('M j, Y') }}</dd></div>
                                </dl>
                                <a href="{{ route('items.show', $item) }}" class="inline-flex font-semibold text-indigo-600 hover:text-indigo-800">View details</a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div>{{ $items->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
