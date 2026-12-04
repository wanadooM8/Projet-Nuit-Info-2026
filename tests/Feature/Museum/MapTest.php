<?php

namespace Tests\Feature\Museum;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MapTest extends TestCase
{
    public function test_map_lists_the_41_rooms_grouped_by_era(): void
    {
        $this->get(route('museum.map'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('museum/map')
                ->has('eras', 4)
                ->where('eras.0.name', 'L\'écran partout')
                ->has('eras.0.exhibits', 10)
                ->has('eras.1.exhibits', 10)
                ->has('eras.2.exhibits', 10)
                ->has('eras.3.exhibits', 11)
                ->where('eras.0.exhibits.0.year', 2006)
                ->where('eras.3.exhibits.10.year', 2046)
                ->where('eras.2.exhibits.0.kind', 'present')
                ->has('eras.0.exhibits.0', fn (Assert $exhibit) => $exhibit
                    ->hasAll(['year', 'title', 'tagline', 'kind', 'placeholder']))
            );
    }
}
