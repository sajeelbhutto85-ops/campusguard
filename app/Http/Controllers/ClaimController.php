<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClaimRequest;
use App\Models\Claim;
use App\Models\Item;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClaimController extends Controller
{
    public function store(StoreClaimRequest $request, Item $item, ClaimService $claimService): RedirectResponse
    {
        $claimService->submitClaim($request->user(), $item, $request->validated());

        return redirect()
            ->route('items.show', $item)
            ->with('status', 'Your claim has been submitted for review.');
    }

    public function updateStatus(Request $request, Claim $claim, ClaimService $claimService): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'disputed'])],
        ]);

        $claimService->reviewClaim($request->user(), $claim, $validated['status']);

        return back()->with('status', 'Claim status updated.');
    }
}
