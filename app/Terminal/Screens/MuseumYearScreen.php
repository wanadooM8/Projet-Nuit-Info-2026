<?php

namespace App\Terminal\Screens;

use App\Models\ExhibitVote;
use App\Museum\Era;
use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Écran terminal d'une salle du musée (`/annee/{year}`).
 */
final class MuseumYearScreen implements Screen
{
    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $year = (int) $request->route('year');

        $exhibit = $this->exhibits->find($year);
        $era = $this->exhibits->eraFor($year);
        $malice = $this->exhibits->maliceFor($year);
        $previous = $this->exhibits->previous($year);
        $next = $this->exhibits->next($year);
        $votes = (int) (ExhibitVote::query()->where('year', $year)->value('count') ?? 0);

        $eraColor = $this->eraColor($era->id);
        $kindLabel = $this->kindLabel($exhibit->kind);

        $lines = [
            $this->eraBanner($canvas, $era, $eraColor, $kindLabel),
            '',
            $canvas->title("{$exhibit->year} · {$exhibit->emoji} {$exhibit->title}"),
            $canvas->center($canvas->style($exhibit->tagline, 'italic '.$eraColor)),
            '',
            $this->illustrationBox($canvas, $exhibit, $eraColor),
            '',
        ];

        array_push($lines, ...$canvas->wrap($exhibit->summary));

        foreach ($exhibit->body as $paragraph) {
            $lines[] = '';
            array_push($lines, ...$canvas->wrap($paragraph));
        }

        if ($exhibit->people !== [] || $exhibit->place !== '') {
            $lines[] = '';
            $meta = [];

            if ($exhibit->people !== []) {
                $meta[] = 'Acteurs : '.implode(', ', $exhibit->people);
            }

            if ($exhibit->place !== '') {
                $meta[] = 'Lieu : '.$exhibit->place;
            }

            foreach ($meta as $entry) {
                array_push($lines, ...$canvas->wrap($canvas->style($entry, 'gray')));
            }
        }

        if ($exhibit->didYouKnow !== '') {
            $lines[] = '';
            array_push($lines, ...$canvas->box($exhibit->didYouKnow, 'Le saviez-vous ?'));
        }

        $lines[] = '';
        array_push($lines, ...$this->kairoBox($canvas, $exhibit, $malice));

        $lines[] = '';
        $lines[] = $canvas->style("♥ Votes pour {$exhibit->year} : {$votes}", 'magenta');

        $lines[] = '';
        $lines[] = $canvas->rule('─');
        array_push($lines, ...$this->navigationLines($canvas, $request->root(), $year, $previous, $next));
        $lines[] = '';

        return $canvas->render($lines);
    }

    private function eraBanner(Canvas $canvas, Era $era, string $color, string $kindLabel): string
    {
        $left = " ÉPOQUE {$era->id} · {$era->name} ({$era->startYear}–{$era->endYear}) ";
        $right = " [{$kindLabel}] ";
        $gap = max(1, Canvas::WIDTH - Canvas::width($left) - Canvas::width($right));

        return $canvas->style($left.str_repeat(' ', $gap).$right, 'bold '.$color);
    }

    /**
     * @return list<string>
     */
    private function illustrationBox(Canvas $canvas, Exhibit $exhibit, string $color): array
    {
        $artLines = $exhibit->ascii !== []
            ? $exhibit->ascii
            : [
                "   {$exhibit->emoji}   ",
                ' ┌─────┐ ',
                " │ {$exhibit->year}│ ",
                ' └─────┘ ',
            ];

        $innerWidth = Canvas::WIDTH - 4;
        $maxWidth = 0;

        foreach ($artLines as $line) {
            $maxWidth = max($maxWidth, Canvas::width($line));
        }

        $leftPad = str_repeat(' ', max(0, intdiv($innerWidth - min($innerWidth, $maxWidth), 2)));
        $centered = array_map(
            static fn (string $line): string => $leftPad.$canvas->style($line, $color),
            $artLines,
        );

        return $canvas->boxLines($centered, 'Vitrine '.$exhibit->year);
    }

    /**
     * @return list<string>
     */
    private function kairoBox(Canvas $canvas, Exhibit $exhibit, int $malice): array
    {
        [$label, $style] = match (true) {
            $malice <= 0 => ['Kairo · serviable', 'cyan'],
            $malice === 1 => ['Kairo · taquine', 'green'],
            $malice === 2 => ['Kairo · malicieuse', 'yellow'],
            $malice === 3 => ['Kairo · sournoise', 'magenta'],
            $malice === 4 => ['Kairo · menaçante', 'red'],
            default => ['Kairo · PRISE DE CONTRÔLE', 'bold red'],
        };

        $comment = $exhibit->mascot['comment'] !== ''
            ? $exhibit->mascot['comment']
            : "Bienvenue dans la salle {$exhibit->year}.";

        $wrapped = array_map(
            static fn (string $line): string => $canvas->style($line, $style),
            $canvas->wrap($comment, Canvas::WIDTH - 4),
        );

        return $canvas->box($wrapped, $label);
    }

    /**
     * @return list<string>
     */
    private function navigationLines(Canvas $canvas, string $root, int $year, ?Exhibit $previous, ?Exhibit $next): array
    {
        $lines = [$canvas->bold('Navigation')];

        if ($previous !== null) {
            $lines[] = '  ← '.$previous->year.' : '.$canvas->style("curl -sL {$root}/annee/{$previous->year}", 'cyan');
        }

        if ($next !== null) {
            $lines[] = '  → '.$next->year.' : '.$canvas->style("curl -sL {$root}/annee/{$next->year}", 'cyan');
        }

        $lines[] = '  ☰ Plan  : '.$canvas->style("curl -sL {$root}/plan", 'cyan');
        $lines[] = '  ♥ Voter pour cet objet :';
        $lines[] = '    '.$canvas->style("curl -sL -d \"\" {$root}/annee/{$year}/vote", 'magenta');

        return $lines;
    }

    private function eraColor(int $eraId): string
    {
        return match ($eraId) {
            1 => 'yellow',
            2 => 'magenta',
            3 => 'cyan',
            default => 'green',
        };
    }

    private function kindLabel(string $kind): string
    {
        return match ($kind) {
            'real' => 'objet réel',
            'present' => 'présent · 2026',
            default => 'objet imaginé',
        };
    }
}
