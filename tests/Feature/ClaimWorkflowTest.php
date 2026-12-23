<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClaimWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_submit_one_claim_for_an_open_found_item(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($owner);

        $this->actingAs($claimant)
            ->post(route('claims.store', $item), [
                'proof_answer' => 'There is a keychain inside the side pocket.',
                'additional_notes' => 'I lost it yesterday.',
            ])
            ->assertRedirect(route('items.show', $item))
            ->assertSessionHas('status', 'Your claim has been submitted for review.');

        $claim = Claim::query()->firstOrFail();
        $this->assertSame('pending', $claim->status);
        $this->assertSame($claimant->id, $claim->claimant_id);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $claimant->id,
            'action' => 'claim.submitted',
            'subject_id' => $claim->id,
        ]);

        $this->post(route('claims.store', $item), [
            'proof_answer' => 'Another answer.',
        ])->assertSessionHasErrors([
            'claim' => 'You have already submitted a claim for this item.',
        ]);

        $this->assertSame(1, Claim::query()->count());
    }

    public function test_owners_and_claimants_for_non_open_found_items_are_rejected(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $foundItem = $this->createItem($owner);
        $lostItem = $this->createItem($owner, ['type' => 'lost']);
        $claimedItem = $this->createItem($owner, ['status' => 'claimed']);

        $this->actingAs($owner)
            ->post(route('claims.store', $foundItem), ['proof_answer' => 'My item.'])
            ->assertSessionHasErrors([
                'claim' => 'You cannot submit a claim for your own item.',
            ]);

        $this->actingAs($claimant)
            ->post(route('claims.store', $lostItem), ['proof_answer' => 'My item.'])
            ->assertSessionHasErrors([
                'claim' => 'Only open found items can be claimed.',
            ]);

        $this->post(route('claims.store', $claimedItem), ['proof_answer' => 'My item.'])
            ->assertSessionHasErrors([
                'claim' => 'Only open found items can be claimed.',
            ]);

        $this->assertSame(0, Claim::query()->count());
    }

    public function test_an_owner_approval_claims_the_item_and_rejects_other_pending_claims(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $otherClaimant = User::factory()->create();
        $item = $this->createItem($owner);
        $approvedClaim = $this->createClaim($item, $claimant);
        $otherClaim = $this->createClaim($item, $otherClaimant);

        $this->actingAs($owner)
            ->patch(route('claims.update-status', $approvedClaim), ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Claim status updated.');

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'claimed',
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $approvedClaim->id,
            'status' => 'approved',
            'reviewed_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $otherClaim->id,
            'status' => 'rejected',
            'reviewed_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'claim.approved',
            'subject_id' => $approvedClaim->id,
        ]);
    }

    public function test_a_disputed_claim_can_be_finalized_by_an_administrator(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $item = $this->createItem($owner);
        $claim = $this->createClaim($item, $claimant);

        $this->actingAs($owner)
            ->patch(route('claims.update-status', $claim), ['status' => 'disputed'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.claims.update-status', $claim), ['status' => 'rejected'])
            ->assertRedirect();

        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'rejected',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'open',
        ]);
    }

    public function test_claim_submission_validates_proof_and_additional_notes(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($owner);

        $this->actingAs($claimant)
            ->from(route('items.show', $item))
            ->post(route('claims.store', $item), [
                'additional_notes' => str_repeat('N', 1001),
            ])
            ->assertSessionHasErrors(['proof_answer', 'additional_notes']);

        $this->assertSame(0, Claim::query()->count());
    }

    public function test_claimant_can_see_the_question_and_their_claim_status_but_guests_cannot_see_claimant_details(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create([
            'student_id' => 'CG-1042',
            'phone' => '03001234567',
        ]);
        $item = $this->createItem($owner, [
            'verification_question' => 'What color is the zipper?',
        ]);
        $claim = $this->createClaim($item, $claimant, [
            'proof_answer' => 'It is blue.',
        ]);

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertDontSee('CG-1042')
            ->assertDontSee('03001234567')
            ->assertDontSee('It is blue.');

        $this->actingAs($claimant)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('What color is the zipper?')
            ->assertSee('Your claim')
            ->assertSee('Pending');

        $this->actingAs($owner)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('CG-1042')
            ->assertSee('03001234567')
            ->assertSee('It is blue.');
    }

    public function test_guests_are_redirected_and_non_owners_cannot_review_claims(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $otherUser = User::factory()->create();
        $item = $this->createItem($owner);
        $claim = $this->createClaim($item, $claimant);

        $this->patch(route('claims.update-status', $claim), ['status' => 'approved'])
            ->assertRedirect(route('login'));
        $this->post(route('claims.store', $item), ['proof_answer' => 'My item.'])
            ->assertRedirect(route('login'));

        $this->actingAs($otherUser)
            ->patch(route('claims.update-status', $claim), ['status' => 'approved'])
            ->assertForbidden();

        $this->assertSame('pending', $claim->refresh()->status);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createItem(User $owner, array $attributes = []): Item
    {
        $category = Category::firstOrCreate(
            ['slug' => 'claim-category'],
            ['name' => 'Claim category'],
        );

        return Item::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Found water bottle',
            'description' => 'A blue water bottle.',
            'type' => 'found',
            'location' => 'Library',
            'incident_date' => '2026-12-20',
            'verification_question' => 'What color is the bottle cap?',
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createClaim(Item $item, User $claimant, array $attributes = []): Claim
    {
        return Claim::create([
            'item_id' => $item->id,
            'claimant_id' => $claimant->id,
            'proof_answer' => 'The bottle has a scratch on the bottom.',
            'status' => 'pending',
            ...$attributes,
        ]);
    }
}
