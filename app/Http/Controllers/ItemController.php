<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $items = Item::query()
            ->with(['category', 'user'])
            ->when(! $user?->isAdmin(), function (Builder $query) use ($user): void {
                $query->where(function (Builder $visibilityQuery) use ($user): void {
                    $visibilityQuery->where('status', '!=', 'hidden');

                    if ($user !== null) {
                        $visibilityQuery->orWhere('user_id', $user->id);
                    }
                });
            })
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $keyword = '%'.trim($request->string('q')->toString()).'%';
                $query->where(function (Builder $searchQuery) use ($keyword): void {
                    $searchQuery
                        ->where('title', 'like', $keyword)
                        ->orWhere('description', 'like', $keyword)
                        ->orWhere('location', 'like', $keyword);
                });
            })
            ->when(in_array($request->query('type'), ['lost', 'found'], true), function (Builder $query) use ($request): void {
                $query->where('type', $request->query('type'));
            })
            ->when($request->filled('category_id') && $request->integer('category_id') > 0, function (Builder $query) use ($request): void {
                $query->where('category_id', $request->integer('category_id'));
            })
            ->when(in_array($request->query('status'), ['open', 'claimed', 'resolved', 'hidden'], true), function (Builder $query) use ($request): void {
                $query->where('status', $request->query('status'));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get();

        return view('items.index', compact('items', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get();

        return view('items.create', compact('categories'));
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        unset($attributes['image']);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('items', 'public');

            if ($imagePath === false) {
                throw new RuntimeException('The item image could not be stored.');
            }
        }

        $item = Item::create([
            ...$attributes,
            'user_id' => $request->user()->id,
            'image_path' => $imagePath,
        ]);

        $this->logActivity($request->user(), 'item.created', $item, $item->title);

        return redirect()->route('items.show', $item)->with('status', 'Item created successfully.');
    }

    public function show(Request $request, Item $item): View
    {
        if ($item->status === 'hidden'
            && ! $request->user()?->isAdmin()
            && $item->user_id !== $request->user()?->id) {
            abort(404);
        }

        $item->load(['category', 'user']);
        $user = $request->user();
        $isOwnerOrAdmin = $user !== null
            && ($user->isAdmin() || $item->user_id === $user->id);
        $submittedClaim = null;

        if ($isOwnerOrAdmin) {
            $item->load(['claims.claimant']);
        } elseif ($user !== null && $item->type === 'found') {
            $submittedClaim = $item->claims()
                ->where('claimant_id', $user->id)
                ->first();
        }

        return view('items.show', compact('item', 'submittedClaim'));
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        $categories = Category::query()->orderBy('name')->get();

        return view('items.edit', compact('item', 'categories'));
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        $attributes = $request->validated();
        unset($attributes['image']);

        $previousImagePath = $item->image_path;
        $imageReplaced = $request->hasFile('image');

        if ($imageReplaced) {
            $imagePath = $request->file('image')->store('items', 'public');

            if ($imagePath === false) {
                throw new RuntimeException('The item image could not be stored.');
            }

            $attributes['image_path'] = $imagePath;
        }

        if ($attributes['type'] === 'lost') {
            $attributes['verification_question'] = null;
        }

        $item->update($attributes);

        if ($imageReplaced && $previousImagePath !== null) {
            $this->deleteImage($previousImagePath);
        }

        $this->logActivity($request->user(), 'item.updated', $item, $item->title);

        return redirect()->route('items.show', $item)->with('status', 'Item updated successfully.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $imagePath = $item->image_path;
        $this->logActivity($request->user(), 'item.deleted', $item, $item->title);
        $item->delete();

        if ($imagePath !== null) {
            $this->deleteImage($imagePath);
        }

        return redirect()->route('items.index')->with('status', 'Item deleted successfully.');
    }

    private function logActivity(User $user, string $action, Item $item, string $details): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => Item::class,
            'subject_id' => $item->id,
            'details' => $details,
        ]);
    }

    private function deleteImage(string $path): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('The item image could not be deleted.');
        }
    }
}
