<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_error_page_renders_with_back_button(): void
    {
        $response = $this->get('/halaman-yang-pasti-tidak-ada-12345');

        $response->assertStatus(404);
        $response->assertSee('404');
        $response->assertSee('Halaman Tidak Ditemukan');
        $response->assertSee('Kembali ke Halaman Sebelumnya');
        $response->assertSee('Ke Dashboard');
    }

    public function test_403_error_page_renders_with_back_button_when_unauthorized(): void
    {
        $cashier = User::create([
            'name' => 'Kasir Siti',
            'email' => 'kasir@apotek.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Kasir attempts to access manager-only route (e.g. /users)
        $response = $this->actingAs($cashier)->get('/users');

        $response->assertStatus(403);
        $response->assertSee('403');
        $response->assertSee('Kembali ke Halaman Sebelumnya');
        $response->assertSee('Ke Dashboard');
    }

    public function test_editing_non_existent_model_shows_custom_404_error_page(): void
    {
        $manager = User::create([
            'name' => 'Manager Budi',
            'email' => 'manager@apotek.com',
            'role' => 'manager',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($manager)->get('/products/999999/edit');

        $response->assertStatus(404);
        $response->assertSee('Gagal Membuka Form Edit: Data Tidak Ditemukan');
        $response->assertSee('Data yang Ingin Diedit Tidak Ditemukan');
        $response->assertSee('Kembali ke Halaman Sebelumnya');
        $response->assertSee('Ke Master Obat');
    }
}
