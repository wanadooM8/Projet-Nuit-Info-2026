<?php

namespace Tests\Feature\Shop;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReplicaTest extends TestCase
{
    public function test_exhibit_with_a_souvenir_links_to_its_replica(): void
    {
        $this->get(route('museum.year', ['year' => 2026, 'detail' => 2007]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('exhibitDetail', fn (Assert $reload) => $reload
                    ->where('exhibitDetail.replica.slug', 'replique-smartphone-tactile-2007')
                    ->whereType('exhibitDetail.replica.title', 'string')
                )
            );
    }

    public function test_exhibit_without_a_souvenir_has_no_replica(): void
    {
        $this->get(route('museum.year', ['year' => 2026, 'detail' => 2015]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('exhibitDetail', fn (Assert $reload) => $reload
                    ->where('exhibitDetail.replica', null)
                )
            );
    }
}
