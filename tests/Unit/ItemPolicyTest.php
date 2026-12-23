<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Models\User;
use App\Policies\ItemPolicy;
use PHPUnit\Framework\TestCase;

class ItemPolicyTest extends TestCase
{
    public function test_only_the_owner_or_an_admin_can_update_or_delete_items(): void
    {
        $policy = new ItemPolicy;
        $owner = new User;
        $owner->setAttribute('id', 10);
        $owner->setAttribute('role', 'user');
        $otherUser = new User;
        $otherUser->setAttribute('id', 20);
        $otherUser->setAttribute('role', 'user');
        $admin = new User;
        $admin->setAttribute('id', 30);
        $admin->setAttribute('role', 'admin');
        $item = new Item;
        $item->setAttribute('user_id', 10);

        $this->assertTrue($policy->update($owner, $item));
        $this->assertTrue($policy->delete($owner, $item));
        $this->assertFalse($policy->update($otherUser, $item));
        $this->assertFalse($policy->delete($otherUser, $item));
        $this->assertTrue($policy->update($admin, $item));
        $this->assertTrue($policy->delete($admin, $item));
    }
}
