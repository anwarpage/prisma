<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_loads(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('PRISMA')
            ->assertSee('BPS Kabupaten Banjar');
    }

    public function test_login_and_authenticated_dashboard_routes_load(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke PRISMA');

        $this->get('/admin/login')
            ->assertStatus(200)
            ->assertSee('PRISMA');

        $this->post('/login', ['email' => 'kepala.banjar@bps.go.id', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertStatus(200);
    }
}
