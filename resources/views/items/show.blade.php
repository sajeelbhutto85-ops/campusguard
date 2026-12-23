<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $item->title }}</h2>
            <div class="flex gap-2">
                @can('update', $item)
                    <a href="{{ route('items.edit', $item) }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Edit</a>
                @endcan
                @can('delete', $item)
                    <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Delete this item report?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Delete</button>
                    </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <article class="overflow-hidden rounded-lg bg-white shadow">
                @if ($item->image_path)
                    <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->title }}" class="max-h-[32rem] w-full object-contain">
                @endif
                <div class="space-y-5 p-6">
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $item->type === 'lost' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">{{ ucfirst($item->type) }}</span>
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-sm font-semibold text-gray-700">{{ ucfirst($item->status) }}</span>
                    </div>
                    <p class="whitespace-pre-line text-gray-700">{{ $item->description }}</p>
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="font-semibold text-gray-900">Category</dt><dd class="text-gray-600">{{ $item->category->name }}</dd></div>
                        <div><dt class="font-semibold text-gray-900">Location</dt><dd class="text-gray-600">{{ $item->location }}</dd></div>
                        <div><dt class="font-semibold text-gray-900">Date</dt><dd class="text-gray-600">{{ $item->incident_date->format('F j, Y') }}</dd></div>
                        <div><dt class="font-semibold text-gray-900">Reported by</dt><dd class="text-gray-600">{{ $item->user->name }}</dd></div>
                    </dl>

                    @if (auth()->user()?->isAdmin() || auth()->id() === $item->user_id)
                        @if ($item->verification_question)
                            <div class="rounded-md bg-amber-50 p-4">
                                <h3 class="font-semibold text-amber-900">Verification question</h3>
                                <p class="mt-1 text-sm text-amber-800">{{ $item->verification_question }}</p>
                            </div>
                        @endif
                    @endif
                </div>
            </article>

            <a href="{{ route('items.index') }}" class="inline-flex font-semibold text-indigo-600 hover:text-indigo-800">← Back to all items</a>
        </div>
    </div>
</x-app-layout>
