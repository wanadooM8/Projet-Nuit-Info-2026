<?php

namespace App\Terminal\Screens;

use App\Models\ExhibitVote;
use App\Museum\Era;
use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\BigDigits;
use App\Terminal\Ui\Columns;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Podium;
use App\Terminal\Ui\Sticker;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Écran terminal d'une salle du musée (`/annee/{year}`), la pièce du site en texte (design.md § 12.4) :
 *
 * 1. le bandeau d'époque (étiquette et cadran) avec l'année et la nature de l'objet ;
 * 2. la vitrine-podium de l'époque à gauche, la plaque à droite (année en grands chiffres sur le
 *    laiton, le cyan ou la crème de l'époque, titre, accroche, lieu et acteurs) ;
 * 3. toute la fiche à lire sur 72 colonnes avec une marge de 4, ses sources, « Le saviez-vous ? » ;
 * 4. en bas, vu en premier : Kairo et sa bulle, la frise 2006 → 2046, les votes et les commandes
 *    pour continuer la visite.
 *
 * Malice ≥ 4 (2042 → 2046) : le bandeau passe au rouge `alert` du terminal et Kairo menace ;
 * le texte de la fiche reste intact.
 */
final class MuseumYearScreen implements Screen
{
    /** Marge des blocs de lecture : 4 colonnes, puis 72 colonnes utiles. */
    private const MARGIN = '    ';

    private const READING_WIDTH = Canvas::WIDTH - 4;

    private const GUTTER = 2;

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $year = (int) $request->route('year');

        $exhibit = $this->exhibits->find($year);
        $era = $this->exhibits->eraFor($year);
        $malice = $this->exhibits->maliceFor($year);
        $votes = (int) (ExhibitVote::query()->where('year', $year)->value('count') ?? 0);

        $podium = Podium::render($canvas, $era->id, $exhibit->ascii, Podium::WIDTH, $exhibit->year);
        $plaqueWidth = Canvas::WIDTH - Podium::WIDTH - self::GUTTER;

        $lines = [
            ...$this->band($canvas, $era, $exhibit, $malice),
            '',
            ...Columns::pair($canvas, $podium, $this->plaque($canvas, $exhibit, $era, $plaqueWidth), Podium::WIDTH, self::GUTTER),
            '',
            ...$this->reading($canvas, $exhibit),
        ];

        if ($exhibit->didYouKnow !== '') {
            $lines[] = '';
            array_push($lines, ...$this->indent(Sticker::text($canvas, $exhibit->didYouKnow, 'Le saviez-vous ?', self::READING_WIDTH)));
        }

        $comment = $exhibit->mascot['comment'] !== ''
            ? $exhibit->mascot['comment']
            : "Bienvenue dans la salle {$exhibit->year}.";

        $lines[] = '';
        array_push($lines, ...$this->indent(Kairo::says($canvas, $comment, $malice, self::READING_WIDTH)));
        $lines[] = '';
        array_push($lines, ...$this->indent(Timeline::render($canvas, $year)));
        $lines[] = '';
        $lines[] = '  '.$canvas->style("♥ Votes pour {$exhibit->year} : {$votes}", 'bold fg:love');
        array_push($lines, ...CommandList::render($canvas, $this->commands($request->root(), $year)));
        $lines[] = '';

        return $canvas->render($lines);
    }

    /**
     * Bandeau d'époque ; au rouge du terminal quand Kairo prend la main (malice ≥ 4).
     *
     * @return list<string>
     */
    private function band(Canvas $canvas, Era $era, Exhibit $exhibit, int $malice): array
    {
        $right = $exhibit->kind === 'present'
            ? "présent · {$exhibit->year}"
            : "{$exhibit->year} · {$this->kindLabel($exhibit->kind)}";

        if ($malice < 4) {
            return Band::era($canvas, $era, $right);
        }

        return Band::plain(
            $canvas,
            "ÉPOQUE {$era->id} · {$era->name} · {$era->startYear}–{$era->endYear}",
            Band::dial($era->id).'  '.$right,
            'alert',
            'cream',
        );
    }

    /**
     * La plaque du podium (design.md § 6.3) : l'année gravée sur la couleur de plaque de l'époque,
     * le titre en gras, l'accroche, puis le lieu et les acteurs en retrait.
     *
     * @return list<string>
     */
    private function plaque(Canvas $canvas, Exhibit $exhibit, Era $era, int $width): array
    {
        $lines = BigDigits::render($canvas, (string) $exhibit->year, "bold fg:ink bg:era{$era->id}-plaque", 1);
        $lines[] = '';

        foreach ($canvas->wrap($exhibit->title, $width) as $line) {
            $lines[] = $canvas->bold($line);
        }

        array_push($lines, ...$canvas->wrap($exhibit->tagline, $width));

        $details = array_filter([$exhibit->place, implode(', ', $exhibit->people)]);

        if ($details !== []) {
            $lines[] = '';

            foreach ($details as $detail) {
                foreach ($canvas->wrap($detail, $width) as $line) {
                    $lines[] = $canvas->style($line, 'dim');
                }
            }
        }

        return $lines;
    }

    /**
     * Toute la fiche (palier « parcours ») : résumé, corps et sources, sur 72 colonnes.
     *
     * @return list<string>
     */
    private function reading(Canvas $canvas, Exhibit $exhibit): array
    {
        $lines = $canvas->wrap($exhibit->summary, self::READING_WIDTH, self::MARGIN);

        foreach ($exhibit->body as $paragraph) {
            $lines[] = '';
            array_push($lines, ...$canvas->wrap($paragraph, self::READING_WIDTH, self::MARGIN));
        }

        if ($exhibit->sources !== []) {
            $lines[] = '';
            $lines[] = self::MARGIN.$canvas->style('Sources', 'dim');

            foreach ($exhibit->sources as $source) {
                $entry = rtrim("· {$source['label']}  {$source['url']}");
                $entries = Canvas::width(self::MARGIN.$entry) <= self::READING_WIDTH
                    ? [self::MARGIN.$entry]
                    : [
                        ...$canvas->wrap("· {$source['label']}", self::READING_WIDTH, self::MARGIN),
                        ...$canvas->wrap($source['url'], self::READING_WIDTH, self::MARGIN.'  '),
                    ];

                foreach ($entries as $line) {
                    $lines[] = $canvas->style($line, 'dim');
                }
            }
        }

        return $lines;
    }

    /**
     * Commandes pour continuer la visite (bas de l'écran, vu en premier). Libellés de 6 colonnes :
     * avec l'URL publique, même la commande de vote tient sur sa ligne (80 colonnes pile).
     *
     * @return array<string, string>
     */
    private function commands(string $root, int $year): array
    {
        $commands = [];
        $previous = $this->exhibits->previous($year);
        $next = $this->exhibits->next($year);

        if ($previous !== null) {
            $commands["◄ {$previous->year}"] = "curl -sL {$root}/annee/{$previous->year}";
        }

        if ($next !== null) {
            $commands["► {$next->year}"] = "curl -sL {$root}/annee/{$next->year}";
        }

        $commands['≡ plan'] = "curl -sL {$root}/plan";
        $commands['♥ vote'] = "curl -sL -d \"\" {$root}/annee/{$year}/vote";

        return $commands;
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function indent(array $lines): array
    {
        return array_map(static fn (string $line): string => self::MARGIN.$line, $lines);
    }

    private function kindLabel(string $kind): string
    {
        return match ($kind) {
            'real' => 'objet réel',
            'present' => 'présent',
            default => 'objet imaginé',
        };
    }
}
