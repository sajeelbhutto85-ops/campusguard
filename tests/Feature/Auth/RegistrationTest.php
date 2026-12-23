<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSee('student_id')
            ->assertSee('phone');
    }

    public function test_new_users_can_register_with_optional_student_contact_details(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'student_id' => 'CG-1042',
            'phone' => '03001234567',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'student_id' => 'CG-1042',
            'phone' => '03001234567',
            'role' => 'user',
        ]);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_rejects_student_contact_values_over_their_limits(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'student_id' => str_repeat('S', 51),
            'phone' => str_repeat('1', 21),
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['student_id', 'phone']);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
