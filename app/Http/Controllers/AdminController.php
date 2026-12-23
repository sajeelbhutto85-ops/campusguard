<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AdminController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users' => User::query()->count(),
            'items' => Item::query()->count(),
            'openItems' => Item::query()->where('status', 'open')->count(),
            'resolvedItems' => Item::query()->where('status', 'resolved')->count(),
            'pendingClaims' => Claim::query()->where('status', 'pending')->count(),
            'disputedClaims' => Claim::query()->where('status', 'disputed')->count(),
        ];
        $items = Item::query()
            ->with('user')
            ->latest()
            ->paginate(10, ['*'], 'items_page')
            ->withQueryString();
        $claims = Claim::query()
            ->with(['item', 'claimant', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'disputed' THEN 0 WHEN status = 'pending' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(10, ['*'], 'claims_page')
            ->withQueryString();
        $activityLogs = ActivityLog::query()
            ->with('user')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.dashboard', compact('stats', 'items', 'claims', 'activityLogs'));
    }

    public function updateItemStatus(Request $request, Item $item): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'hidden', 'resolved'])],
        ]);

        $item->update(['status' => $validated['status']]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'item.moderated',
            'subject_type' => Item::class,
            'subject_id' => $item->id,
            'details' => 'Set item status to '.$validated['status'].': '.$item->title,
        ]);

        return back()->with('status', 'Item status updated.');
    }

    public function destroyItem(Request $request, Item $item): RedirectResponse
    {
        $imagePath = $item->image_path;

        DB::transaction(function () use ($item, $request): void {
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'item.deleted',
                'subject_type' => Item::class,
                'subject_id' => $item->id,
                'details' => 'Admin deleted item: '.$item->title,
            ]);

            $item->delete();
        });

        if ($imagePath !== null) {
            $disk = Storage::disk('public');

            if ($disk->exists($imagePath) && ! $disk->delete($imagePath)) {
                throw new RuntimeException('The item image could not be deleted.');
            }
        }

        return back()->with('status', 'Item deleted.');
    }

    public function updateClaimStatus(Request $request, Claim $claim, ClaimService $claimService): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $claimService->reviewClaim($request->user(), $claim, $validated['status']);

        return back()->with('status', 'Claim status updated.');
    }
}
