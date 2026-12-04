<?php

namespace App\Terminal\Screens;

use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Sticker;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `/aide` en terminal, avec les composants de l'accueil : chaque commande expliquée, les options
 * d'affichage, un raccourci shell et l'astuce Windows ; le bas de l'écran ramène au musée.
 */
final class HelpScreen implements Screen
{
    private const INDENT = '   ';

    /**
     * Options d'affichage : option → effet.
     *
     * @var array<string, string>
     */
    private const OPTIONS = [
        '?nocolor' => 'sans couleurs (ou NO_COLOR côté serveur)',
        '?couleurs=16' => '16 couleurs, pour les terminaux anciens',
        '?simple' => 'texte linéaire, sans cadres ni dessins (lecteur d\'écran)',
        '?format=html' => 'la version web, même depuis curl',
        '?format=txt' => 'la version texte, même depuis un navigateur',
        '-L' => 'suit les redirections : garde-le',
    ];

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $width = Canvas::WIDTH - strlen(self::INDENT);
        $lines = [
            Band::plain($canvas, 'AIDE · LE MUSÉE DES RÉUSSITES EN TERMINAL', '2006 → 2046', 'cream', 'ink'),
            '',
        ];

        foreach (Commands::available() as $command) {
            $lines[] = self::INDENT.$canvas->bold('► '.$command['summary']);
            array_push($lines, ...$canvas->wrap($command['details'], Canvas::WIDTH, self::INDENT.'  '));
            $lines[] = self::INDENT.'  '.CommandList::command($canvas, Commands::curl($command));
            $lines[] = '';
        }

        array_push($lines, ...$this->indent(Sticker::lines($canvas, $this->options($canvas), 'Options d\'affichage', $width)));
        $lines[] = '';
        array_push($lines, ...$this->indent(Sticker::lines($canvas, $this->shortcut($canvas), 'Astuce : un raccourci', $width)));
        $lines[] = '';
        array_push($lines, ...CommandList::render($canvas, $this->nextSteps(), Canvas::WIDTH, self::INDENT));
        $lines[] = '';
        $lines[] = self::INDENT.$canvas->style('≡ Tu es dans l\'aide · une commande ci-dessus pour entrer au musée', 'dim');

        return $canvas->render($lines);
    }

    /**
     * @return list<string>
     */
    private function options(Canvas $canvas): array
    {
        $lines = [];

        foreach (self::OPTIONS as $option => $effect) {
            $lines[] = $canvas->bold($canvas->pad($option, 14)).$effect;
        }

        return $lines;
    }

    /**
     * Une fonction shell pour taper moins, et la commande à utiliser sous Windows.
     *
     * @return list<string>
     */
    private function shortcut(Canvas $canvas): array
    {
        $root = Commands::baseUrl();

        return [
            'Dans ton shell (bash, zsh) :',
            $canvas->bold('musee() { curl -sL "'.$root.'/$1"; }'),
            'puis '.$canvas->bold('musee 2012').', '.$canvas->bold('musee plan').' ou '.$canvas->bold('musee aide').'.',
            '',
            'Windows : dans PowerShell, tape '.$canvas->bold('curl.exe').' (et pas curl).',
        ];
    }

    /**
     * Où aller ensuite : la salle d'arrivée et l'accueil.
     *
     * @return array<string, string>
     */
    private function nextSteps(): array
    {
        $commands = [];

        foreach (Commands::available() as $command) {
            if (in_array($command['route'], ['museum.year', 'home'], true)) {
                $commands[$command['label']] = Commands::curl($command);
            }
        }

        return $commands;
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function indent(array $lines): array
    {
        return array_map(fn (string $line): string => self::INDENT.$line, $lines);
    }
}
