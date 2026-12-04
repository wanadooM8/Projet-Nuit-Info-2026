<?php

namespace Tests\Feature;

use App\Terminal\Canvas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Raccourci /{année} (TRM-16) : `curl -sL …/2012` mène à la salle 2012, sur le web comme en curl.
 */
class ShortYearRouteTest extends TestCase
{
    use InteractsWithTerminal;
    use RefreshDatabase;

    /**
     * @return array<string, array{int}>
     */
    public static function exhibitedYears(): array
    {
        return ['première salle' => [2006], 'une salle' => [2012], 'dernière salle' => [2046]];
    }

    #[DataProvider('exhibitedYears')]
    public function test_web_short_year_redirects_to_the_room(int $year): void
    {
        $this->get("/{$year}")
            ->assertStatus(302)
            ->assertRedirect(route('museum.year', ['year' => $year]));
    }

    public function test_curl_short_year_keeps_a_text_redirect(): void
    {
        $response = $this->getTerminal('/2012')->assertStatus(302);

        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->assertSame(route('museum.year', ['year' => 2012]), $response->headers->get('Location'));
        $this->assertStringNotContainsString('<', (string) $response->getContent());
    }

    public function test_curl_following_the_short_year_shows_the_room_and_keeps_the_options(): void
    {
        $this->assertStringContainsString('nocolor', (string) $this->getTerminal('/2012?nocolor')->headers->get('Location'));

        $response = $this->withHeaders(['User-Agent' => 'curl/8.5.0'])->followingRedirects()->get('/2012?nocolor');

        $this->assertTerminalScreen($response)->assertOk();
        $content = (string) $response->getContent();
        $this->assertStringContainsString('2012', Canvas::stripAnsi($content));
        $this->assertStringNotContainsString("\e", $content);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function outOfRangeYears(): array
    {
        return ['en 1999' => ['/1999'], 'en 2005' => ['/2005'], 'en 2047' => ['/2047'], 'cinq chiffres' => ['/20126']];
    }

    #[DataProvider('outOfRangeYears')]
    public function test_years_outside_the_museum_are_not_found(string $uri): void
    {
        $this->get($uri)->assertNotFound();

        $this->assertTerminalScreen($this->getTerminal($uri.'?nocolor'))->assertNotFound();
    }

    public function test_the_short_route_does_not_shadow_the_other_pages(): void
    {
        foreach (['/aide', '/plan', '/boutique'] as $uri) {
            $this->get($uri)->assertOk();
        }

        $this->get('/mascotte')->assertRedirect('/');
        $this->get('/voyage/2046')->assertRedirect(route('museum.year', ['year' => 2046]));
    }
}
