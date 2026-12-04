<?php

namespace Tests\Feature\Terminal;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Ui\BigDigits;
use App\Terminal\Ui\Columns;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Podium;
use App\Terminal\Ui\Sticker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * `?simple` (TRM-22) : texte linéaire pour les lecteurs d'écran, sans cadres ni dessins, qui garde
 * tout le texte des écrans.
 */
class SimpleModeTest extends TestCase
{
    use InteractsWithTerminal;
    use RefreshDatabase;

    public function test_home_is_linear_and_keeps_its_text(): void
    {
        $content = $this->simpleScreen($this->getTerminal('/?simple&nocolor'))->assertOk()->getContent();
        $text = $this->normalized((string) $content);

        foreach (['Le Musée des Réussites', '41 salles', 'Kairo dit : ', 'ERREUR TEMPORELLE projeté en 2026'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }

        foreach (Commands::available() as $command) {
            $this->assertStringContainsString('- '.$command['label'].' : '.Commands::curl($command), (string) $content);
        }

        $lines = explode("\n", (string) $content);
        $this->assertMatchesRegularExpression('/^=+$/', $lines[1], 'Le titre est souligné de « = ».');
    }

    public function test_room_is_linear_and_keeps_the_whole_exhibit(): void
    {
        $exhibit = app(ExhibitRepository::class)->find(2012);
        $content = (string) $this->simpleScreen($this->getTerminal('/annee/2012?simple&nocolor'))->assertOk()->getContent();
        $text = $this->normalized($content);

        foreach ([$exhibit->title, $exhibit->tagline, $exhibit->summary, $exhibit->didYouKnow, ...$exhibit->body] as $paragraph) {
            $this->assertStringContainsString($this->normalized($paragraph), $text);
        }

        $this->assertStringContainsString('Kairo dit : ', $text);
        $this->assertStringContainsString('♥ Votes pour 2012 : 0', $text);
        $this->assertStringContainsString('curl -sL -d "" ', $text);
    }

    public function test_map_vote_and_not_found_screens_are_linear(): void
    {
        $map = $this->normalized((string) $this->simpleScreen($this->getTerminal('/plan?simple&nocolor'))->assertOk()->getContent());

        foreach ([2006, 2012, 2026, 2046] as $year) {
            $this->assertStringContainsString((string) $year, $map);
        }

        $this->assertStringContainsString('ÉPOQUE 4 sur 4', $map);
        $this->assertDoesNotMatchRegularExpression(
            '/^[\d ]+$/m',
            Canvas::stripAnsi((string) $this->getTerminal('/plan?simple&nocolor')->getContent()),
            'Le podium du plan ne laisse pas de rangs orphelins (« 1 », « 2 3 »).',
        );

        $vote = $this->normalized((string) $this->simpleScreen($this->postTerminal('/annee/2012/vote?simple&nocolor'))->assertOk()->getContent());
        $this->assertStringContainsString('Vote enregistré', $vote);
        $this->assertStringContainsString('Kairo dit : ', $vote);

        $missing = $this->normalized((string) $this->simpleScreen($this->getTerminal('/annee/2047?simple&nocolor'))->assertNotFound()->getContent());
        $this->assertStringContainsString('2047', $missing);
        $this->assertStringContainsString('Kairo dit : ', $missing);
    }

    public function test_simple_mode_keeps_colors_unless_nocolor_is_given(): void
    {
        $content = (string) $this->simpleScreen($this->getTerminal('/annee/2012?simple'))->assertOk()->getContent();

        $this->assertStringContainsString("\e[", $content);

        $home = explode("\n", Canvas::stripAnsi((string) $this->simpleScreen($this->getTerminal('/?simple'))->getContent()));
        $this->assertSame('Le Musée des Réussites · 2006 → 2046 · tu es en 2026', $home[0]);
        $this->assertSame(str_repeat('=', mb_strwidth($home[0])), $home[1]);
    }

    public function test_help_documents_the_simple_mode(): void
    {
        $this->getTerminal('/aide?nocolor')->assertSee('?simple');
    }

    public function test_components_render_linear_versions(): void
    {
        config(['app.url' => 'https://projet-nuit-info.alwaysdata.net']);
        $canvas = new Canvas(false, 256, true);

        $this->assertSame([], Podium::render($canvas, 1, ['  /\\  ']));
        $this->assertSame([], Kairo::sprite($canvas, 2));
        $this->assertSame(['Kairo dit : Bienvenue.'], Kairo::says($canvas, 'Bienvenue.', 2));
        $this->assertSame(['2012'], BigDigits::render($canvas, '2012'));
        $this->assertSame(['Le saviez-vous ?', '----------------', 'Une anecdote.'], Sticker::text($canvas, 'Une anecdote.', 'Le saviez-vous ?'));
        $this->assertSame(['gauche', 'droite'], Columns::pair($canvas, ['gauche', ''], ['', 'droite'], 10));
        $this->assertSame(
            ['- Le plan : curl -sL https://projet-nuit-info.alwaysdata.net/plan', '- Voter ♥ :', 'curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2026/vote'],
            CommandList::render($canvas, [
                'Le plan' => Commands::curl(['method' => 'GET', 'path' => '/plan']),
                'Voter ♥' => Commands::curl(['method' => 'POST', 'path' => '/annee/2026/vote']),
            ]),
        );
    }

    /**
     * Écran terminal valide, sans glyphe de cadre, de bloc ni de carré.
     *
     * @param  TestResponse<Response>  $response
     * @return TestResponse<Response>
     */
    private function simpleScreen(TestResponse $response): TestResponse
    {
        $this->assertTerminalScreen($response);

        $content = Canvas::stripAnsi((string) $response->getContent());
        $this->assertDoesNotMatchRegularExpression(Canvas::DRAWING_PATTERN, $content, 'Le mode ?simple contient un cadre ou un dessin.');

        return $response;
    }

    private function normalized(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', Canvas::stripAnsi($text)));
    }
}
