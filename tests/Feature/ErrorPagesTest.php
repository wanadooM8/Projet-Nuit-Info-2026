<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_unknown_url_renders_the_themed_404_page(): void
    {
        $this->get('/nimportequoi')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('errors/error')
                ->where('status', 404)
                ->has('name'));
    }

    public function test_year_outside_the_museum_renders_the_themed_404_page(): void
    {
        $this->get('/annee/1999')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('errors/error')
                ->where('status', 404));
    }

    public function test_terminal_clients_keep_their_text_404(): void
    {
        $this->withHeaders(['User-Agent' => 'curl/8.5.0'])
            ->get('/nimportequoi')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');
    }

    public function test_json_clients_keep_a_json_404(): void
    {
        $this->getJson('/nimportequoi')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
