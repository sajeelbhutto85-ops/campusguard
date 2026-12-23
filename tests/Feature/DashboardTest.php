<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_posted_items_submitted_claims_and_incoming_claims(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $postedItem = $this->createItem($user, 'Posted category');
        $itemTheUserClaimed = $this->createItem($otherUser, 'Claimed category');
        $incomingClaim = $this->createClaim($postedItem, $otherUser);
        $submittedClaim = $this->createClaim($itemTheUserClaimed, $user);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My Posted Items')
            ->assertSee('My Submitted Claims')
            ->assertSee('Incoming Claims')
            ->assertSee($postedItem->title)
            ->assertSee($itemTheUserClaimed->title)
            ->assertSee($incomingClaim->claimant->name)
            ->assertSee(ucfirst($submittedClaim->status));
    }

    public function test_guests_are_redirected_from_the_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    private function createItem(User $owner, string $categoryName): Item
    {
        $category = Category::create([
            'name' => $categoryName,
            'slug' => Str::slug($categoryName),
        ]);

        return Item::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Dashboard '.$categoryName,
            'description' => 'Dashboard test item.',
            'type' => 'found',
            'location' => 'Campus',
            'incident_date' => '2026-12-20',
            'verification_question' => 'What color is it?',
        ]);
    }

    private function createClaim(Item $item, User $claimant): Claim
    {
        return Claim::create([
            'item_id' => $item->id,
            'claimant_id' => $claimant->id,
            'proof_answer' => 'It is blue.',
            'status' => 'pending',
        ]);
    }
}
