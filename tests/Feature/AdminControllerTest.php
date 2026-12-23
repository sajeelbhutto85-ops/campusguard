<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_panel_requires_authentication_and_admin_role(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_view_stats_moderate_items_and_review_claims(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($owner);
        $claim = Claim::create([
            'item_id' => $item->id,
            'claimant_id' => $claimant->id,
            'proof_answer' => 'A unique mark is on the bottom.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin Panel')
            ->assertSee('Pending claims')
            ->assertSee($item->title)
            ->assertSee($claimant->name)
            ->assertSee('Admin Panel');

        $this->patch(route('admin.claims.update-status', $claim), ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Claim status updated.');

        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'claimed',
        ]);

        $this->patch(route('admin.items.update-status', $item), ['status' => 'hidden'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Item status updated.');

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'hidden',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'item.moderated',
            'subject_id' => $item->id,
        ]);
    }

    public function test_admin_can_delete_an_item_and_record_the_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $item = $this->createItem($owner);

        $this->actingAs($admin)
            ->delete(route('admin.items.destroy', $item))
            ->assertRedirect()
            ->assertSessionHas('status', 'Item deleted.');

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'item.deleted',
            'subject_id' => $item->id,
        ]);
    }

    private function createItem(User $owner): Item
    {
        $category = Category::create([
            'name' => 'Admin category',
            'slug' => 'admin-category',
        ]);

        return Item::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Found headphones',
            'description' => 'Black headphones.',
            'type' => 'found',
            'location' => 'Cafeteria',
            'incident_date' => '2026-12-20',
            'status' => 'open',
        ]);
    }
}
