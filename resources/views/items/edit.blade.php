<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Edit item</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data" class="space-y-6 rounded-lg bg-white p-6 shadow">
                @csrf
                @method('PUT')
                @include('items.partials.form', ['item' => $item])
                <div class="flex items-center gap-3">
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700">Save changes</button>
                    <a href="{{ route('items.show', $item) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
