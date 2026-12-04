<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Les commandes affichées doivent rester copiables avec l'URL publique (longue) :
 * aucune ligne rognée par « … ».
 */
class TerminalCommandsFitTest extends TestCase
{
    use InteractsWithTerminal;
    use RefreshDatabase;

    private const PUBLIC_ROOT = 'https://projet-nuit-info.alwaysdata.net';

    public function test_room_map_and_vote_screens_never_cut_a_command(): void
    {
        $screens = [
            $this->getTerminal(self::PUBLIC_ROOT.'/annee/2012?nocolor'),
            $this->getTerminal(self::PUBLIC_ROOT.'/plan?nocolor'),
            $this->getTerminal(self::PUBLIC_ROOT.'/mascotte?annee=2044&nocolor'),
            $this->postTerminal(self::PUBLIC_ROOT.'/annee/2012/vote?nocolor'),
        ];

        foreach ($screens as $response) {
            $this->assertTerminalScreen($response)->assertOk();

            foreach (explode("\n", Canvas::stripAnsi((string) $response->getContent())) as $line) {
                if (str_contains($line, 'curl ')) {
                    $this->assertStringEndsNotWith('…', $line, "Commande rognée : « {$line} »");
                }
            }
        }

        $this->assertStringContainsString(
            'curl -sL -d "" '.self::PUBLIC_ROOT.'/annee/2012/vote',
            (string) $screens[0]->getContent(),
        );
    }
}
