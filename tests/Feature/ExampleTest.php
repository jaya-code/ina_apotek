<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'manager@test.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($manager)->get('/');

        $response->assertStatus(200);
    }
}
