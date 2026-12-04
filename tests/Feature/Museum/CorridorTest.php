<?php

namespace Tests\Feature\Museum;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CorridorTest extends TestCase
{
    public function test_corridor_exposes_the_41_rooms_in_order(): void
    {
        $this->get(route('museum.year', ['year' => 2012]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('museum/corridor')
                ->where('currentYear', 2012)
                ->has('exhibits', 41)
                ->where('exhibits.0.year', 2006)
                ->where('exhibits.40.year', 2046)
                ->has('exhibits.0', fn (Assert $exhibit) => $exhibit
                    ->hasAll(['year', 'slug', 'title', 'tagline', 'kind', 'era', 'emoji', 'image_alt'])
                    ->etc())
            );
    }

    public function test_corridor_exposes_the_four_eras(): void
    {
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentYear', 2026)
                ->has('eras', 4)
                ->where('eras.2.id', 3)
            );
    }

    public function test_exhibit_era_follows_the_year(): void
    {
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('exhibits.0.era', 1)
                ->where('exhibits.10.era', 2)
                ->where('exhibits.20.era', 3)
                ->where('exhibits.30.era', 4)
                ->where('exhibits.40.era', 4)
            );
    }

    public function test_year_outside_the_museum_is_not_found(): void
    {
        $this->get('/annee/2005')->assertNotFound();
        $this->get('/annee/2047')->assertNotFound();
    }

    public function test_exhibit_detail_is_loaded_on_demand_via_partial_reload(): void
    {
        $this->get(route('museum.year', ['year' => 2026]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('exhibitDetail')
            );

        $this->get(route('museum.year', ['year' => 2026, 'detail' => 2012]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('exhibitDetail', fn (Assert $reload) => $reload
                    ->where('exhibitDetail.year', 2012)
                    ->where('exhibitDetail.era', 1)
                    ->where('exhibitDetail.malice', 0)
                    ->hasAll(['exhibitDetail.body', 'exhibitDetail.did_you_know', 'exhibitDetail.sources', 'exhibitDetail.mascot'])
                )
            );
    }
}
