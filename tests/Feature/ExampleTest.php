<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_to_login_from_home(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_login_and_register_pages_load(): void
    {
        $this->get(route('login'))->assertStatus(200);
        $this->get(route('register'))->assertStatus(200);
    }

    public function test_authenticated_user_can_access_editor_and_profile(): void
    {
        $user = new User(
            id: '00000000-0000-0000-0000-000000000001',
            email: 'tester@example.com',
            username: 'Tester',
            password: 'hashed-password',
            user_face: null,
        );

        $this->actingAs($user)
            ->get(route('face-blur.index'))
            ->assertStatus(200);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertStatus(200);
    }
}