<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_public_landing_page_loads(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('PRISMA')
            ->assertSee('BPS Kabupaten Banjar');
    }

    public function test_login_and_dashboard_preview_routes_load_without_database(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke Portal PRISMA');

        $this->post('/login', ['role' => 'SUPER_ADMIN'])
            ->assertRedirect('/dashboard?role=SUPER_ADMIN');

        $this->get('/dashboard?role=SUPER_ADMIN')
            ->assertStatus(200)
            ->assertSee('Registrasi Peserta &amp; Penempatan Magang', false);

        $this->get('/admin/login')
            ->assertStatus(200)
            ->assertSee('PRISMA');
    }
}
