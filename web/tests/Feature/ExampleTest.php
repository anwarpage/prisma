<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_marketing_pages_load(): void
    {
        foreach (['/', '/tentang', '/fitur', '/panduan'] as $url) {
            $this->get($url)
                ->assertStatus(200)
                ->assertSee('PRISMA')
                ->assertSee('BPS Kabupaten Banjar')
                ->assertSee('>Masuk</a>', false);
        }

        $this->get('/docs')->assertRedirect('/panduan');
    }

    public function test_login_and_authenticated_dashboard_routes_load(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke PRISMA');

        $this->get('/admin/login')->assertNotFound();

        $this->post('/login', ['email' => 'kepala.banjar@bps.go.id', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertStatus(200);
    }
}
