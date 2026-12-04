<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Toutes les routes de SPEC.md § 9.3 existent et répondent.
 */
class RoutesTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function inertiaPages(): array
    {
        return [
            'accueil' => ['/', 'museum/corridor'],
            'salle' => ['/annee/2012', 'museum/corridor'],
            'plan' => ['/plan', 'museum/map'],
            'aide' => ['/aide', 'help'],
            'boutique' => ['/boutique', 'shop/index'],
            'produit' => ['/boutique/chaussettes-rs-100-lot-de-3', 'shop/show'],
        ];
    }

    #[DataProvider('inertiaPages')]
    public function test_page_renders_its_inertia_component(string $uri, string $component): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    }

    public function test_corridor_starts_in_2026(): void
    {
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('currentYear', 2026));
    }

    public function test_year_room_receives_the_requested_year(): void
    {
        $this->get(route('museum.year', ['year' => 2046]))
            ->assertInertia(fn (Assert $page) => $page->where('currentYear', 2046));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function outOfRangeYears(): array
    {
        return [
            'avant 2006' => ['/annee/2005'],
            'après 2046' => ['/annee/2047'],
            'pas une année' => ['/annee/abcd'],
            'voyage hors bornes' => ['/voyage/1999'],
        ];
    }

    #[DataProvider('outOfRangeYears')]
    public function test_years_outside_the_museum_are_not_found(string $uri): void
    {
        $this->get($uri)->assertNotFound();
    }

    public function test_travel_redirects_to_the_year_room(): void
    {
        $this->get(route('travel', ['year' => 2030]))
            ->assertRedirect(route('museum.year', ['year' => 2030]));
    }

    public function test_mascot_page_redirects_home_in_a_browser(): void
    {
        $this->get(route('mascot'))->assertRedirect(route('home'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function postRoutes(): array
    {
        return [
            'vote' => ['/annee/2012/vote'],
            'explication IA' => ['/boutique/chaussettes-rs-100-lot-de-3/expliquer'],
        ];
    }

    #[DataProvider('postRoutes')]
    public function test_post_routes_redirect_back(string $uri): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->from('/plan')
            ->post($uri)
            ->assertRedirect('/plan');
    }
}
