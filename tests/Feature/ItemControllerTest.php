<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_browse_visible_items_without_seeing_verification_questions(): void
    {
        $category = $this->createCategory();
        $owner = User::factory()->create();
        $item = $this->createItem($owner, $category, [
            'type' => 'found',
            'verification_question' => 'What is the serial number?',
        ]);
        $hiddenItem = $this->createItem($owner, $category, [
            'title' => 'Hidden item',
            'status' => 'hidden',
        ]);

        $this->get(route('items.index'))
            ->assertOk()
            ->assertSee($item->title)
            ->assertDontSee($hiddenItem->title);

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertDontSee('What is the serial number?');

        $this->actingAs($owner)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('What is the serial number?');

        auth()->logout();
        $this->get(route('items.show', $hiddenItem))->assertNotFound();
    }

    public function test_found_reports_require_a_verification_question_and_upload_images(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = $this->createCategory();
        $attributes = [
            'category_id' => $category->id,
            'title' => 'Blue backpack',
            'description' => 'Found near the library.',
            'type' => 'found',
            'location' => 'Library',
            'incident_date' => '2026-12-20',
        ];

        $this->actingAs($user)
            ->from(route('items.create'))
            ->post(route('items.store'), $attributes)
            ->assertSessionHasErrors([
                'verification_question' => 'The verification question field is required when type is found.',
            ]);

        $this->post(route('items.store'), [
            ...$attributes,
            'verification_question' => 'What is inside the front pocket?',
            'image' => UploadedFile::fake()->image('backpack.jpg'),
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $item = Item::query()->where('title', 'Blue backpack')->firstOrFail();
        $this->assertSame($user->id, $item->user_id);
        $this->assertSame('What is inside the front pocket?', $item->verification_question);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'item.created',
            'subject_id' => $item->id,
        ]);
        Storage::disk('public')->assertExists($item->image_path);
    }

    public function test_only_the_owner_can_update_an_item_and_lost_items_clear_the_question(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = $this->createCategory();
        $item = $this->createItem($owner, $category, [
            'type' => 'found',
            'verification_question' => 'What is the serial number?',
        ]);
        $attributes = [
            'category_id' => $category->id,
            'title' => 'Blue backpack',
            'description' => 'A backpack reported lost.',
            'type' => 'lost',
            'location' => 'Lecture hall',
            'incident_date' => '2026-12-21',
        ];

        $this->actingAs($otherUser)
            ->put(route('items.update', $item), $attributes)
            ->assertForbidden();

        $this->assertSame('found', $item->refresh()->type);

        $this->actingAs($owner)
            ->put(route('items.update', $item), $attributes)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('items.show', $item));

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'type' => 'lost',
            'verification_question' => null,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'item.updated',
            'subject_id' => $item->id,
        ]);
    }

    public function test_item_search_and_filters_match_the_requested_fields(): void
    {
        $owner = User::factory()->create();
        $category = $this->createCategory();
        $otherCategory = Category::create([
            'name' => 'Other category',
            'slug' => 'other-category',
        ]);
        $matchedItem = $this->createItem($owner, $category, [
            'title' => 'Black phone',
            'description' => 'Found near a stairwell.',
            'type' => 'found',
            'location' => 'Science Hall',
        ]);
        $this->createItem($owner, $otherCategory, [
            'title' => 'Black notebook',
            'description' => 'Found near a stairwell.',
            'type' => 'found',
            'location' => 'Science Hall',
        ]);

        $this->get(route('items.index', [
            'q' => 'Black',
            'type' => 'found',
            'category_id' => $category->id,
            'status' => 'open',
        ]))
            ->assertOk()
            ->assertSee($matchedItem->title)
            ->assertDontSee('Black notebook');

        $this->get(route('items.index', ['q' => 'stairwell']))
            ->assertOk()
            ->assertSee($matchedItem->title);

        $this->get(route('items.index', ['q' => 'Science Hall']))
            ->assertOk()
            ->assertSee($matchedItem->title);
    }

    public function test_replacing_and_deleting_an_item_removes_its_public_images(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $category = $this->createCategory();
        $oldImage = UploadedFile::fake()->image('old.jpg')->store('items', 'public');
        $item = $this->createItem($owner, $category, ['image_path' => $oldImage]);
        $newImage = UploadedFile::fake()->image('new.jpg');

        $this->actingAs($owner)
            ->put(route('items.update', $item), [
                'category_id' => $category->id,
                'title' => $item->title,
                'description' => $item->description,
                'type' => $item->type,
                'location' => $item->location,
                'incident_date' => $item->incident_date->format('Y-m-d'),
                'image' => $newImage,
            ])
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertNotSame($oldImage, $item->image_path);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($item->image_path);

        $newImagePath = $item->image_path;
        $this->delete(route('items.destroy', $item))
            ->assertRedirect(route('items.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        Storage::disk('public')->assertMissing($newImagePath);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'item.deleted',
            'subject_id' => $item->id,
        ]);
    }

    public function test_guests_are_redirected_from_item_creation(): void
    {
        $this->get(route('items.create'))
            ->assertRedirect(route('login'));
    }

    private function createCategory(): Category
    {
        return Category::create([
            'name' => 'Test category',
            'slug' => 'test-category',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createItem(User $owner, Category $category, array $attributes = []): Item
    {
        return Item::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Lost keys',
            'description' => 'A set of keys with a blue tag.',
            'type' => 'lost',
            'location' => 'Student center',
            'incident_date' => '2026-12-19',
            ...$attributes,
        ]);
    }
}
