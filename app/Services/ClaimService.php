<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClaimService
{
    /**
     * @param  array{proof_answer: string, additional_notes?: ?string}  $data
     */
    public function submitClaim(User $claimant, Item $item, array $data): Claim
    {
        return DB::transaction(function () use ($claimant, $data, $item): Claim {
            $lockedItem = Item::query()
                ->lockForUpdate()
                ->findOrFail($item->id);

            if ($lockedItem->user_id === $claimant->id) {
                throw ValidationException::withMessages([
                    'claim' => 'You cannot submit a claim for your own item.',
                ]);
            }

            if ($lockedItem->type !== 'found' || $lockedItem->status !== 'open') {
                throw ValidationException::withMessages([
                    'claim' => 'Only open found items can be claimed.',
                ]);
            }

            if ($lockedItem->claims()->where('claimant_id', $claimant->id)->exists()) {
                throw ValidationException::withMessages([
                    'claim' => 'You have already submitted a claim for this item.',
                ]);
            }

            $claim = $lockedItem->claims()->create([
                'claimant_id' => $claimant->id,
                'proof_answer' => $data['proof_answer'],
                'additional_notes' => $data['additional_notes'] ?? null,
                'status' => 'pending',
            ]);

            ActivityLog::create([
                'user_id' => $claimant->id,
                'action' => 'claim.submitted',
                'subject_type' => Claim::class,
                'subject_id' => $claim->id,
                'details' => 'Submitted a claim for item: '.$lockedItem->title,
            ]);

            return $claim;
        });
    }

    public function reviewClaim(User $reviewer, Claim $claim, string $decision): Claim
    {
        if (! in_array($decision, ['approved', 'rejected', 'disputed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Choose a valid claim decision.',
            ]);
        }

        return DB::transaction(function () use ($claim, $decision, $reviewer): Claim {
            $lockedClaim = Claim::query()
                ->lockForUpdate()
                ->findOrFail($claim->id);
            $item = Item::query()
                ->lockForUpdate()
                ->findOrFail($lockedClaim->item_id);

            if (! $reviewer->isAdmin() && $item->user_id !== $reviewer->id) {
                abort(403);
            }

            if (! in_array($lockedClaim->status, ['pending', 'disputed'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending or disputed claims can be reviewed.',
                ]);
            }

            if ($decision === 'approved') {
                if ($item->type !== 'found' || $item->status !== 'open') {
                    throw ValidationException::withMessages([
                        'status' => 'This item is no longer available to approve a claim.',
                    ]);
                }

                $item->update(['status' => 'claimed']);

                $item->claims()
                    ->where('id', '!=', $lockedClaim->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'reviewed_by' => $reviewer->id,
                    ]);
            }

            $lockedClaim->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
            ]);

            ActivityLog::create([
                'user_id' => $reviewer->id,
                'action' => 'claim.'.$decision,
                'subject_type' => Claim::class,
                'subject_id' => $lockedClaim->id,
                'details' => 'Claim '.$decision.' for item: '.$item->title,
            ]);

            return $lockedClaim->refresh();
        });
    }
}
