<div>
    <label for="type" class="block text-sm font-medium text-gray-700">Type</label>
    <select id="type" name="type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <option value="">Choose lost or found</option>
        <option value="lost" @selected(old('type', $item?->type) === 'lost')>Lost</option>
        <option value="found" @selected(old('type', $item?->type) === 'found')>Found</option>
    </select>
    @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="title" class="block text-sm font-medium text-gray-700">Title</label>
    <input id="title" name="title" type="text" value="{{ old('title', $item?->title) }}" required maxlength="255" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="category_id" class="block text-sm font-medium text-gray-700">Category</label>
    <select id="category_id" name="category_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <option value="">Choose a category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) old('category_id', $item?->category_id) === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    @error('category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
    <textarea id="description" name="description" rows="4" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $item?->description) }}</textarea>
    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
        <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
        <input id="location" name="location" type="text" value="{{ old('location', $item?->location) }}" required maxlength="255" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('location') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="incident_date" class="block text-sm font-medium text-gray-700">Date lost/found</label>
        <input id="incident_date" name="incident_date" type="date" value="{{ old('incident_date', $item?->incident_date?->format('Y-m-d')) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('incident_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
</div>

<div id="verification-question-field">
    <label for="verification_question" class="block text-sm font-medium text-gray-700">Verification question</label>
    <input id="verification_question" name="verification_question" type="text" value="{{ old('verification_question', $item?->verification_question) }}" maxlength="255" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    <p class="mt-1 text-sm text-gray-500">Ask for a detail that helps verify a claimant owns the found item.</p>
    @error('verification_question') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="image" class="block text-sm font-medium text-gray-700">Image (optional)</label>
    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-4 file:py-2">
    <p class="mt-1 text-sm text-gray-500">JPG, JPEG, PNG, or WebP; maximum 2 MB.</p>
    @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @if ($item?->image_path)
        <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->title }}" class="mt-3 h-32 rounded-md object-cover">
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const type = document.getElementById('type');
        const questionField = document.getElementById('verification-question-field');
        const question = document.getElementById('verification_question');

        const updateQuestionVisibility = () => {
            const isFound = type.value === 'found';
            questionField.hidden = !isFound;
            question.required = isFound;
        };

        type.addEventListener('change', updateQuestionVisibility);
        updateQuestionVisibility();
    });
</script>
