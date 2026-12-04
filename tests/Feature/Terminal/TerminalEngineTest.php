<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Moteur terminal (TRM-01) : détection des clients, aiguillage vers les écrans, rendu 80 colonnes.
 */
class TerminalEngineTest extends TestCase
{
    use InteractsWithTerminal;

    /**
     * @return array<string, array{0: string}>
     */
    public static function terminalUserAgents(): array
    {
        return [
            'curl' => ['curl/8.5.0'],
            'wget' => ['Wget/1.21.4'],
            'httpie' => ['HTTPie/3.2.2'],
            'xh' => ['xh/0.22.0'],
        ];
    }

    #[DataProvider('terminalUserAgents')]
    public function test_command_line_clients_receive_text(string $userAgent): void
    {
        $response = $this->get('/aide', ['User-Agent' => $userAgent]);

        $this->assertTerminalScreen($response)->assertOk();
    }

    public function test_browsers_keep_the_web_page(): void
    {
        $this->get('/aide', ['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/133.0'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertSee('<div', false);
    }

    public function test_every_response_varies_on_user_agent_and_accept(): void
    {
        foreach (['curl/8.5.0', 'Mozilla/5.0 Firefox/133.0'] as $userAgent) {
            $vary = $this->get('/aide', ['User-Agent' => $userAgent])->headers->all('vary');

            $this->assertContains('User-Agent', $this->varyValues($vary));
            $this->assertContains('Accept', $this->varyValues($vary));
        }
    }

    public function test_format_query_overrides_detection(): void
    {
        $this->assertTerminalScreen($this->get('/aide?format=txt', ['User-Agent' => 'Mozilla/5.0 Firefox/133.0']));

        $this->getTerminal('/aide?format=html')
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function test_accept_text_plain_is_served_as_text(): void
    {
        $this->assertTerminalScreen($this->get('/aide', [
            'User-Agent' => 'SomeScript/1.0',
            'Accept' => 'text/plain',
        ]));
    }

    public function test_inertia_visits_are_never_served_as_text(): void
    {
        $response = $this->getTerminal('/aide', ['X-Inertia' => 'true']);

        $this->assertStringNotContainsString('text/plain', (string) $response->headers->get('Content-Type'));
    }

    public function test_route_without_screen_gets_the_unavailable_screen(): void
    {
        Route::get('/salle-sans-ecran', static fn (): string => 'page web')->name('test.sans-ecran');
        app('router')->getRoutes()->refreshNameLookups();

        $this->assertTerminalScreen($this->getTerminal('/salle-sans-ecran?nocolor'))
            ->assertOk()
            ->assertSee('Pas encore disponible en terminal')
            ->assertSee('/salle-sans-ecran')
            ->assertSee('Kairo · serviable')
            ->assertSee('/aide');
    }

    public function test_route_name_selects_the_matching_screen(): void
    {
        $this->defineScreen('TerminalDemoScreen', new class implements Screen
        {
            public function render(Request $request, Response $original): string
            {
                $canvas = Canvas::forRequest($request);

                return $canvas->render([
                    $canvas->title('Démo'),
                    $canvas->box(str_repeat('Une très longue phrase pour vérifier le retour à la ligne. ', 6), 'Encadré'),
                    $canvas->table(['Année', 'Objet'], [['2012', str_repeat('CRISPR-Cas9 ', 12)]]),
                    'Statut web : '.$original->getStatusCode(),
                ]);
            }
        });

        Route::get('/__terminal-demo', fn () => 'page web')->name('terminal.demo');

        $this->assertTerminalScreen($this->getTerminal('/__terminal-demo'))
            ->assertOk()
            ->assertSee('Démo')
            ->assertSee('Statut web : 200');
    }

    public function test_unknown_url_is_a_text_404(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/nulle-part'))
            ->assertNotFound()
            ->assertSee('Salle introuvable')
            ->assertSee('Kairo ·');
    }

    public function test_year_outside_the_museum_is_a_text_404(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/annee/1999'))->assertNotFound();
    }

    public function test_a_year_before_the_museum_points_to_the_first_room(): void
    {
        $response = $this->assertTerminalScreen($this->getTerminal('/annee/1999?nocolor'))
            ->assertNotFound()
            ->assertSee('Salle introuvable · 404')
            ->assertSee("Il n'y a pas de salle 1999 : le musée commence en 2006.", false)
            ->assertSee('/annee/2006');

        $this->assertStringNotContainsString("\e", (string) $response->getContent());
        $this->assertStringContainsString('█ █ █▀█ █ █', (string) $response->getContent(), 'le statut en grands chiffres');
    }

    public function test_a_year_after_the_museum_points_to_the_last_room(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/2050?nocolor'))
            ->assertNotFound()
            ->assertSee("Il n'y a pas de salle 2050 : le musée s'arrête en 2046.", false)
            ->assertSee('/annee/2046');
    }

    public function test_voting_with_a_get_explains_the_post_command(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/annee/2030/vote?nocolor'))
            ->assertStatus(405)
            ->assertSee('Méthode refusée')
            ->assertSee('-d ""', false)
            ->assertSee('/annee/2030/vote');
    }

    public function test_failing_screen_becomes_a_text_500(): void
    {
        $this->defineScreen('TerminalBrokenScreen', new class implements Screen
        {
            public function render(Request $request, Response $original): string
            {
                throw new RuntimeException('écran cassé');
            }
        });

        Route::get('/__terminal-broken', fn () => 'page web')->name('terminal.broken');

        $this->assertTerminalScreen($this->getTerminal('/__terminal-broken'))
            ->assertInternalServerError()
            ->assertSee('Le musée a trébuché');
    }

    public function test_redirect_without_screen_stays_a_readable_redirect(): void
    {
        Route::get('/__terminal-redirect', fn () => redirect('/aide'))->name('terminal.redirect');

        $response = $this->getTerminal('/__terminal-redirect');

        $response->assertRedirect('/aide')
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->assertStringNotContainsString('<', (string) $response->getContent());
    }

    public function test_nocolor_removes_ansi_sequences(): void
    {
        $this->assertStringContainsString("\e[", (string) $this->getTerminal('/aide')->getContent());
        $this->assertStringNotContainsString("\e[", (string) $this->getTerminal('/aide?nocolor')->getContent());
    }

    public function test_canvas_measures_visible_width(): void
    {
        $canvas = new Canvas;

        $this->assertSame(5, Canvas::width($canvas->style('Kairo', 'bold red')));
        $this->assertSame(6, Canvas::width('Année!'));
        $this->assertSame(2, Canvas::width('🧬'));
    }

    public function test_canvas_never_exceeds_the_width(): void
    {
        $canvas = new Canvas;
        $longWord = str_repeat('é', 120);

        $lines = [
            ...$canvas->wrap('Un texte accentué très long. '.str_repeat('Déjà vu ', 30).$longWord),
            ...$canvas->box($longWord.' '.str_repeat('🧬 ', 50), str_repeat('Titre ', 30)),
            ...$canvas->table(['A', 'B', 'C'], [[str_repeat('x', 60), str_repeat('y', 60), str_repeat('z', 60)]]),
            $canvas->center(str_repeat('centre ', 20)),
            $canvas->rule(),
        ];

        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(Canvas::WIDTH, Canvas::width($line), Canvas::stripAnsi($line));
        }

        foreach (explode("\n", $canvas->render([str_repeat('ligne trop longue ', 10)])) as $line) {
            $this->assertLessThanOrEqual(Canvas::WIDTH, Canvas::width($line));
        }
    }

    public function test_canvas_wrap_keeps_whole_words(): void
    {
        $lines = (new Canvas)->wrap('le musée des réussites ouvre ses portes', 12);

        $this->assertSame(['le musée des', 'réussites', 'ouvre ses', 'portes'], $lines);
    }

    /**
     * Rend une classe d'écran visible sous `App\Terminal\Screens\{name}` pour la durée du processus de test.
     */
    private function defineScreen(string $name, Screen $screen): void
    {
        $alias = 'App\\Terminal\\Screens\\'.$name;

        if (! class_exists($alias, false)) {
            class_alias($screen::class, $alias);
        }
    }

    /**
     * @param  array<int, string|null>  $headerLines
     * @return list<string>
     */
    private function varyValues(array $headerLines): array
    {
        $values = [];

        foreach ($headerLines as $line) {
            foreach (explode(',', (string) $line) as $value) {
                $values[] = trim($value);
            }
        }

        return $values;
    }
}
