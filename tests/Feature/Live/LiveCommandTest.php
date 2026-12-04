<?php

namespace Tests\Feature\Live;

use App\Terminal\Canvas;
use App\Terminal\Live\Frame;
use App\Terminal\Live\Konami;
use App\Terminal\Ui\Kairo;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Les phrases tapées après « : » dans la visite interactive (TRM-27).
 */
class LiveCommandTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_every_sentence_gets_an_answer_and_never_an_error(): void
    {
        $sentences = ['', '   ', 'ls', 'cat kairo.txt', 'cat /etc/passwd', 'konami', 'bonjour', 'merci Kairo',
            'qui es-tu ?', 'je suis perdu', 'que se passe-t-il en 2046 ?', 'tu es nul', 'blablabla',
            '<script>alert(1)</script>', 'x', 'é', '1999', '2031', 'aller en 2012', 'plan', 'aide', 'quitter',
            'voter', str_repeat('très long ', 80), "\u{1F680} fusée", '; rm -rf /'];

        foreach ($sentences as $sentence) {
            $response = $this->command($sentence, '/live/plan/2012');
            $status = $response->getStatusCode();

            $this->assertContains($status, [Response::HTTP_OK, Response::HTTP_SEE_OTHER], "« {$sentence} »");

            if ($status === Response::HTTP_OK) {
                $content = (string) $response->getContent();

                $this->assertStringStartsWith(Frame::CLEAR, $content, "« {$sentence} »");
                $this->assertCount(24, explode("\n", substr($content, strlen(Frame::CLEAR))), "« {$sentence} »");
                $this->assertStringNotContainsString('<', $content, "« {$sentence} »");
                $this->assertStringContainsString('Kairo', Canvas::stripAnsi($content), "« {$sentence} »");
                $this->assertSame('/live/commande?depuis=%2Flive%2Fplan%2F2012', $response->headers->get('X-Musee-Input'));
            } else {
                $this->assertSame('', (string) $response->getContent(), 'une redirection sans corps HTML');
            }
        }
    }

    public function test_navigation_commands_redirect_with_303(): void
    {
        $room = Route::has('live.year') ? '/live/annee/2031' : '/live/plan/2031';

        $this->command('2031', '/live')->assertRedirect($room)->assertStatus(303);
        $this->command('aller en 2031', '/live')->assertRedirect($room);
        $this->command('plan', '/live/plan/2041')->assertRedirect('/live/plan/2041');
        $this->command('m', '/live')->assertRedirect('/live/plan/2026');
        $this->command('aide', '/live/plan/2041')->assertRedirect('/live/aide');
        $this->command('quitter', '/live')->assertRedirect('/live/au-revoir');
        $this->command('q', '/live')->assertRedirect('/live/au-revoir');
    }

    public function test_a_year_outside_the_museum_is_answered_by_kairo(): void
    {
        $this->assertStringContainsString('Pas de salle 1999 : le musée va de 2006 à 2046.', $this->screen('1999', '/live'));
    }

    public function test_ls_lists_the_rooms_of_the_current_era_like_ls_l(): void
    {
        $screen = $this->screen('ls', '/live/plan/2041');

        $this->assertSame(11, substr_count($screen, '-rw-r--r--  1 kairo  musée  20'));
        $this->assertStringContainsString('total 11', $screen);
        $this->assertStringContainsString('2046  Le Pacte de 2046', $screen);
    }

    public function test_kairo_journal_hints_at_the_finale_without_giving_the_years(): void
    {
        $screen = $this->screen('cat kairo.txt', '/live');
        $script = json_decode((string) file_get_contents(resource_path('content/mascot/lines.json')), true);

        $this->assertStringContainsString('JOURNAL DE KAIRO', $screen);

        foreach ($script['finale']['questions'] as $question) {
            $year = (int) $question['year'];

            $this->assertStringContainsString('dont les chiffres font '.array_sum(str_split((string) $year)), $screen);
            $this->assertStringNotContainsString((string) $year, $screen);
        }
    }

    public function test_keywords_pick_a_topic_and_anything_else_gets_the_fallback(): void
    {
        $script = json_decode((string) file_get_contents(resource_path('content/mascot/lines.json')), true);

        $this->assertStringContainsAny($script['terminal']['chat']['bonjour']['0'], $this->screen('Bonjour !', '/live/plan/2006'));
        $this->assertStringContainsString('« blablabla »', $this->screen('blablabla', '/live/plan/2006'));
        $this->assertStringContainsAny($script['terminal']['chat']['konami']['0'], $this->screen('konami', '/live/plan/2006'));
    }

    public function test_the_konami_keys_make_kairo_react_on_the_next_page(): void
    {
        $last = null;

        foreach (Konami::SEQUENCE as $key) {
            $last = $this->getTerminal('/live/plan/2006', ['X-Musee-Touche' => $key]);
        }

        $script = json_decode((string) file_get_contents(resource_path('content/mascot/lines.json')), true);

        $this->assertNotNull($last);
        $this->assertStringContainsAny($script['terminal']['chat']['konami']['0'], Canvas::stripAnsi((string) $last->getContent()));
    }

    public function test_an_unsafe_origin_falls_back_to_the_live_home(): void
    {
        $this->command('blabla', 'https://ailleurs.example/live')
            ->assertOk()
            ->assertHeader('X-Musee-Input', '/live/commande?depuis=%2Flive');
    }

    public function test_live_pages_invite_to_type_a_command(): void
    {
        $response = $this->getTerminal('/live/aide', ['X-Musee-Cols' => '80', 'X-Musee-Lines' => '24']);

        $response->assertHeader('X-Musee-Input', '/live/commande?depuis=%2Flive%2Faide');
        $this->assertStringContainsString(': parler', Canvas::stripAnsi((string) $response->getContent()));
    }

    public function test_kairo_reads_nested_terminal_replies(): void
    {
        $this->assertStringContainsString('« ls -z »', (string) Kairo::line('terminal.chat.repli', 0, ['prompt' => 'ls -z']));
    }

    /**
     * @return TestResponse<Response>
     */
    private function command(string $sentence, string $from): TestResponse
    {
        return $this->postTerminal(
            '/live/commande?depuis='.rawurlencode($from),
            ['q' => $sentence],
            ['X-Musee-Cols' => '80', 'X-Musee-Lines' => '24'],
        );
    }

    private function screen(string $sentence, string $from): string
    {
        return Canvas::stripAnsi((string) $this->command($sentence, $from)->assertOk()->getContent());
    }

    /**
     * @param  list<string>  $candidates
     */
    private function assertStringContainsAny(array $candidates, string $haystack): void
    {
        foreach ($candidates as $candidate) {
            $words = array_slice(explode(' ', $candidate), 0, 3);

            if (str_contains(preg_replace('/\s+/u', ' ', $haystack) ?? '', implode(' ', $words))) {
                $this->addToAssertionCount(1);

                return;
            }
        }

        $this->fail('Aucune des répliques attendues : '.implode(' | ', $candidates));
    }
}
