<?php

namespace App\Terminal\Live\Screens;

use App\Museum\Exhibit;
use App\Terminal\Canvas;
use App\Terminal\Ui\BigDigits;
use App\Terminal\Ui\Columns;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Podium;

/**
 * Le contenu d'une salle live (`/live/annee/{year}/{onglet}`, spec live § 6) : quatre onglets —
 * `objet` (podium et plaque), `histoire` (résumé et récit), `kairo` (sa réplique), `savoir` (le saviez-vous,
 * qui, où, sources). Les lignes rendues tiennent dans `$cols` colonnes ; le défilement est fait par l'appelant.
 */
final class YearFrame
{
    /**
     * Onglets dans l'ordre des touches 1 à 4.
     *
     * @var array<string, string>
     */
    public const TABS = [
        'objet' => 'Objet',
        'histoire' => 'Histoire',
        'kairo' => 'Kairo',
        'savoir' => 'Le saviez-vous ?',
    ];

    private const MARGIN = '   ';

    /**
     * « [1 Objet]  2 Histoire  3 Kairo  4 Le saviez-vous ? », l'onglet courant en bandeau d'époque.
     */
    public function tabs(Canvas $canvas, string $current, int $era): string
    {
        $items = [];
        $number = 1;

        foreach (self::TABS as $tab => $label) {
            $text = $number++.' '.$label;
            $items[] = $tab === $current
                ? $canvas->style('['.$text.']', "bold fg:era{$era}-on bg:era{$era}")
                : ' '.$text.' ';
        }

        return ' '.implode(' ', $items);
    }

    /**
     * @return list<string>
     */
    public function content(Canvas $canvas, Exhibit $exhibit, string $tab, int $era, int $malice, int $cols, int $votes = 0, bool $voted = false): array
    {
        $width = min(Canvas::WIDTH, $cols) - 6;

        return match ($tab) {
            'histoire' => $this->story($canvas, $exhibit, $width),
            'kairo' => $this->kairo($canvas, $exhibit, $malice, $width),
            'savoir' => $this->knowledge($canvas, $exhibit, $width),
            default => $this->object($canvas, $exhibit, $era, $cols, $votes, $voted),
        };
    }

    /**
     * Le podium de l'époque à gauche, la plaque à droite (année en grands chiffres, titre, phrase, votes).
     *
     * @return list<string>
     */
    private function object(Canvas $canvas, Exhibit $exhibit, int $era, int $cols, int $votes, bool $voted): array
    {
        $plaqueWidth = min(Canvas::WIDTH, $cols) - Podium::WIDTH - 6;
        $kind = match ($exhibit->kind) {
            'real' => 'objet réel',
            'present' => 'le présent',
            default => 'objet imaginé',
        };

        $plaque = [
            ...BigDigits::render($canvas, (string) $exhibit->year, "bold fg:era{$era}-on bg:era{$era}", 1),
            '',
            ...array_map(static fn (string $line): string => $canvas->bold($line), $canvas->wrap($exhibit->title, $plaqueWidth)),
            ...$canvas->wrap($exhibit->tagline, $plaqueWidth),
            '',
            $canvas->style($kind, 'dim').'   '.$canvas->style('♥', $voted ? 'bold fg:love' : 'dim').' '.$votes,
            $voted ? $canvas->style('ton ♥ est compté', 'dim') : $canvas->style('v pour voter', 'dim'),
        ];

        return array_map(
            static fn (string $line): string => ' '.$line,
            Columns::pair($canvas, Podium::render($canvas, $era, $exhibit->ascii, Podium::WIDTH, $exhibit->year), $plaque, Podium::WIDTH, 3, min(Canvas::WIDTH, $cols) - 2),
        );
    }

    /**
     * @return list<string>
     */
    private function story(Canvas $canvas, Exhibit $exhibit, int $width): array
    {
        $lines = [
            ...array_map(static fn (string $line): string => $canvas->bold($line), $canvas->wrap($exhibit->title, $width, self::MARGIN)),
            '',
            ...$canvas->wrap($exhibit->summary, $width, self::MARGIN),
        ];

        foreach ($exhibit->body as $paragraph) {
            if ($paragraph !== '') {
                $lines = [...$lines, '', ...$canvas->wrap($paragraph, $width, self::MARGIN)];
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function kairo(Canvas $canvas, Exhibit $exhibit, int $malice, int $width): array
    {
        $comment = $exhibit->mascot['comment'] !== ''
            ? $exhibit->mascot['comment']
            : (Kairo::line('room-entered', $malice, ['year' => $exhibit->year, 'title' => $exhibit->title]) ?? 'Bienvenue dans cette salle.');

        return [
            '',
            ...array_map(
                static fn (string $line): string => self::MARGIN.$line,
                Kairo::says($canvas, $comment, $malice, $width, 'grand'),
            ),
            '',
            self::MARGIN.$canvas->style(Kairo::label($malice).' · malice '.$malice.'/5', 'dim'),
        ];
    }

    /**
     * @return list<string>
     */
    private function knowledge(Canvas $canvas, Exhibit $exhibit, int $width): array
    {
        $lines = [
            self::MARGIN.$canvas->bold('Le saviez-vous ?'),
            ...$canvas->wrap($exhibit->didYouKnow !== '' ? $exhibit->didYouKnow : 'Pas encore d\'anecdote pour cette salle.', $width, self::MARGIN),
        ];

        if ($exhibit->people !== []) {
            $lines = [...$lines, '', ...$canvas->wrap($canvas->bold('Qui').' : '.implode(', ', $exhibit->people), $width, self::MARGIN)];
        }

        if ($exhibit->place !== '') {
            $lines = [...$lines, ...$canvas->wrap($canvas->bold('Où').' : '.$exhibit->place, $width, self::MARGIN)];
        }

        $sources = array_map(static fn (array $source): string => $source['label'], $exhibit->sources);

        if ($sources !== []) {
            $lines = [...$lines, '', ...$canvas->wrap($canvas->bold('Sources').' : '.implode(' · ', $sources), $width, self::MARGIN)];
        }

        return $lines;
    }
}
