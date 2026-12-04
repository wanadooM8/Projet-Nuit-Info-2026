<?php

namespace Tests\Concerns;

use App\Terminal\Canvas;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Appels « comme curl » et vérifications communes des écrans terminal (SPEC.md § 9.4).
 */
trait InteractsWithTerminal
{
    /**
     * Appelé par Laravel avant chaque test : oublie les glyphes inconnus des tests précédents.
     */
    protected function setUpInteractsWithTerminal(): void
    {
        Canvas::forgetUnknownGlyphs();
    }

    /**
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    protected function getTerminal(string $uri, array $headers = []): TestResponse
    {
        return $this->get($uri, ['User-Agent' => 'curl/8.5.0', ...$headers]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    protected function postTerminal(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->post($uri, $data, ['User-Agent' => 'curl/8.5.0', ...$headers]);
    }

    /**
     * Texte brut UTF-8, aucune balise, aucune ligne au-delà de 80 colonnes visibles, seulement des
     * séquences SGR (aucune ESC avec `?nocolor`) et des glyphes sûrs (design.md § 12).
     *
     * @param  TestResponse<Response>  $response
     * @return TestResponse<Response>
     */
    protected function assertTerminalScreen(TestResponse $response): TestResponse
    {
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');

        $content = (string) $response->getContent();

        $this->assertNotSame('', trim(Canvas::stripAnsi($content)), 'L\'écran terminal est vide.');
        $this->assertStringNotContainsString('<', $content, 'L\'écran terminal contient une balise.');

        foreach (explode("\n", $content) as $number => $line) {
            $this->assertLessThanOrEqual(
                Canvas::WIDTH,
                Canvas::width($line),
                sprintf('La ligne %d dépasse %d colonnes : « %s »', $number + 1, Canvas::WIDTH, Canvas::stripAnsi($line)),
            );
        }

        $withoutSgr = (string) preg_replace('/\e\[[0-9;]*m/', '', $content);

        $this->assertStringNotContainsString("\e", $withoutSgr, 'L\'écran terminal contient une séquence d\'échappement autre que SGR (ESC[…m).');

        if ($response->baseRequest?->query->has('nocolor')) {
            $this->assertStringNotContainsString("\e", $content, 'Avec ?nocolor, l\'écran terminal ne doit contenir aucune séquence ESC.');
        }

        $this->assertDoesNotMatchRegularExpression(
            '/[^'.Canvas::SAFE_CHARACTERS.']/u',
            $withoutSgr,
            'L\'écran terminal contient un glyphe hors ASCII, Latin-1, Latin étendu A et WGL4.',
        );

        $this->assertSame([], Canvas::unknownGlyphs(), 'Glyphes inconnus remplacés par « ? » (ajoute-les à Canvas::GLYPH_REPLACEMENTS ou change le texte).');

        return $response;
    }
}
