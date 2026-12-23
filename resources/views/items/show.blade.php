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
                    @elseif (auth()->check() && $item->type === 'found' && $item->status === 'open')
                        <div class="rounded-md bg-amber-50 p-4">
                            <h3 class="font-semibold text-amber-900">Verification question</h3>
                            <p class="mt-1 text-sm text-amber-800">{{ $item->verification_question }}</p>
                        </div>
                    @endif
                </div>
            </article>

            @auth
                @if (auth()->user()->isAdmin() || auth()->id() === $item->user_id)
                    <section class="space-y-4 rounded-lg bg-white p-6 shadow">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Submitted claims</h3>
                            <p class="text-sm text-gray-600">Claimant contact and proof are visible only to you and administrators.</p>
                        </div>
                        @forelse ($item->claims as $claim)
                            <article class="space-y-4 rounded-md border border-gray-200 p-4">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <h4 class="font-semibold text-gray-900">{{ $claim->claimant->name }}</h4>
                                        <p class="text-sm text-gray-600">
                                            Student ID: {{ $claim->claimant->student_id ?: 'Not provided' }}
                                            <span class="px-1">·</span>
                                            Phone: {{ $claim->claimant->phone ?: 'Not provided' }}
                                        </p>
                                    </div>
                                    <span class="w-fit rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ ucfirst($claim->status) }}</span>
                                </div>
                                <div>
                                    <h5 class="text-sm font-semibold text-gray-800">Proof answer</h5>
                                    <p class="whitespace-pre-line text-sm text-gray-700">{{ $claim->proof_answer }}</p>
                                </div>
                                @if ($claim->additional_notes)
                                    <div>
                                        <h5 class="text-sm font-semibold text-gray-800">Additional notes</h5>
                                        <p class="whitespace-pre-line text-sm text-gray-700">{{ $claim->additional_notes }}</p>
                                    </div>
                                @endif
                                @if (in_array($claim->status, ['pending', 'disputed'], true))
                                    <div class="flex flex-wrap gap-2">
                                        @foreach (['approved' => 'Approve', 'rejected' => 'Reject', 'disputed' => 'Dispute'] as $decision => $label)
                                            <form method="POST" action="{{ route('claims.update-status', $claim) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $decision }}">
                                                <button type="submit" class="rounded-md px-3 py-2 text-sm font-semibold {{ $decision === 'approved' ? 'bg-green-600 text-white hover:bg-green-700' : ($decision === 'rejected' ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-amber-500 text-white hover:bg-amber-600') }}">
                                                    {{ $label }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endif
                            </article>
                        @empty
                            <p class="text-sm text-gray-600">No claims have been submitted.</p>
                        @endforelse
                    </section>
                @elseif ($item->type === 'found')
                    <section class="space-y-4 rounded-lg bg-white p-6 shadow">
                        @if ($submittedClaim)
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">Your claim</h3>
                                <p class="mt-1 text-sm text-gray-600">
                                    Current status:
                                    <span class="font-semibold text-gray-900">{{ ucfirst($submittedClaim->status) }}</span>
                                </p>
                            </div>
                        @elseif ($item->status === 'open')
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">Is this yours?</h3>
                                <p class="text-sm text-gray-600">Submit an answer to the verification question for the owner to review.</p>
                            </div>
                            <form method="POST" action="{{ route('claims.store', $item) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <label for="proof_answer" class="block text-sm font-medium text-gray-700">Proof answer</label>
                                    <textarea id="proof_answer" name="proof_answer" rows="3" maxlength="1000" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('proof_answer') }}</textarea>
                                    @error('proof_answer') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                    @error('claim') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="additional_notes" class="block text-sm font-medium text-gray-700">Additional notes (optional)</label>
                                    <textarea id="additional_notes" name="additional_notes" rows="3" maxlength="1000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('additional_notes') }}</textarea>
                                    @error('additional_notes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700">Submit claim</button>
                            </form>
                        @endif
                    </section>
                @endif
            @endauth

            <a href="{{ route('items.index') }}" class="inline-flex font-semibold text-indigo-600 hover:text-indigo-800">← Back to all items</a>
        </div>
    </div>
</x-app-layout>
