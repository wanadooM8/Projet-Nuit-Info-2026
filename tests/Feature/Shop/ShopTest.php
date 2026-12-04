<?php

namespace Tests\Feature\Shop;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShopTest extends TestCase
{
    public function test_index_lists_every_catalog_product(): void
    {
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shop/index')
                ->has('products', 5)
                ->where('products.0.slug', 'chaussettes-rs-100-lot-de-3')
                ->where('products.1.slug', 'velo-gravel-grvl-af-apex')
                ->has('products.0', fn (Assert $product) => $product
                    ->hasAll(['slug', 'source', 'profile', 'era', 'title', 'brand', 'tagline', 'price', 'year', 'image']))
                ->whereType('notice', 'string')
            );
    }

    public function test_socks_and_bike_get_different_profiles_and_sections(): void
    {
        $this->get(route('shop.show', 'chaussettes-rs-100-lot-de-3'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shop/show')
                ->where('product.profile', 'everyday')
                ->where('product.sections.0', 'lots')
                ->where('product.image', '/images/shop/chaussettes-rs-100-lot-de-3.svg')
                ->where('currentYear', 2026)
                ->where('related.0.slug', 'velo-gravel-grvl-af-apex')
                ->where('related.1.href', '/annee/2015')
            );

        $this->get(route('shop.show', 'velo-gravel-grvl-af-apex'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.profile', 'technical')
                ->where('product.sections.0', 'geometry')
                ->where('product.price.previous', 1349.99)
            );
    }

    public function test_museum_souvenir_takes_the_year_of_its_room(): void
    {
        $this->get(route('shop.show', 'bouture-de-kelp-2040'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.profile', 'futuristic')
                ->where('currentYear', 2040)
                ->where('product.image', '/images/exhibits/era-4/2040.svg')
            );
    }

    public function test_reviews_written_by_the_team_are_flagged_as_demo(): void
    {
        $this->get(route('shop.show', 'velo-gravel-grvl-af-apex'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.reviews.0.demo', true)
                ->where('product.data.reviews.count', 137)
            );
    }

    public function test_unknown_product_is_not_found(): void
    {
        $this->get(route('shop.show', 'gourde-cameleon'))->assertNotFound();
    }
}
