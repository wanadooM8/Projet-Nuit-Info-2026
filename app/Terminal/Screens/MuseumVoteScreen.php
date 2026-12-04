<?php

namespace App\Terminal\Screens;

use App\Models\ExhibitVote;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\Columns;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Confirmation d'un vote ♥ effectué depuis un client terminal (`curl -sL -d "" …/annee/{year}/vote`) :
 * bandeau, grand ♥ en demi-blocs à côté du nouveau total et du rang, Kairo, frise, commandes.
 *
 * `curl -sL -d "" …/annee/2030/vote?nocolor` :
 *
 * ```text
 *  ♥ Vote enregistré                                                     2030 · ♥ 5
 * ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
 *
 *    ▄██▄ ▄██▄     Vote enregistré · 2030
 *   ███████████    Le vaccin universel contre la grippe
 *   ▀█████████▀    Nouveau total pour 2030 : 5 ♥
 *     ▀█████▀      3e salle la plus aimée sur 41
 *       ▀█▀
 * …Kairo et sa bulle, la frise 2006 → 2046…
 *   Salle 2030  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2030
 *   Le plan     curl -sL https://projet-nuit-info.alwaysdata.net/plan
 * ```
 */
final class MuseumVoteScreen implements Screen
{
    /**
     * Le grand ♥ (11 × 5), en `love`.
     *
     * @var list<string>
     */
    private const HEART = [
        ' ▄██▄ ▄██▄ ',
        '███████████',
        '▀█████████▀',
        '  ▀█████▀  ',
        '    ▀█▀    ',
    ];

    private const HEART_COLUMN = 16;

    private const FALLBACK_LINE = 'Merci pour ton ♥ ! Ton vote est bien enregistré.';

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): Response
    {
        $canvas = Canvas::forRequest($request);
        $year = (int) $request->route('year');

        $exhibit = $this->exhibits->find($year);
        $malice = $this->exhibits->maliceFor($year);
        $counts = ExhibitVote::countsByYear();
        $count = $counts[$year] ?? 0;
        $base = Commands::baseUrl();

        $heart = array_map(
            static fn (string $row): string => '  '.$canvas->style($row, 'fg:love'),
            self::HEART,
        );

        $facts = [
            $canvas->bold("Vote enregistré · {$year}"),
            ...$canvas->wrap($exhibit->title, Canvas::WIDTH - self::HEART_COLUMN - 2),
            $canvas->bold("Nouveau total pour {$year} : {$count} ♥"),
            $this->rank($counts, $year),
        ];

        $lines = [
            ...Band::plain($canvas, '♥ Vote enregistré', "{$year} · ♥ {$count}", 'love', 'ink'),
            '',
            ...Columns::pair($canvas, $heart, $facts, self::HEART_COLUMN),
            '',
            ...Kairo::says($canvas, Kairo::line('success.vote', $malice) ?? self::FALLBACK_LINE, $malice),
            '',
            ...Timeline::render($canvas, $year),
            '',
            ...CommandList::render($canvas, [
                "Salle {$year}" => "curl -sL {$base}/annee/{$year}",
                'Le plan' => "curl -sL {$base}/plan",
            ]),
            '',
        ];

        return new Response($canvas->render($lines), Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * Le rang de la salle parmi les 41 (les salles à égalité partagent leur rang).
     *
     * @param  array<int, int>  $counts
     */
    private function rank(array $counts, int $year): string
    {
        $votes = $counts[$year] ?? 0;
        $rooms = ExhibitRepository::MAX_YEAR - ExhibitRepository::MIN_YEAR + 1;
        $rank = 1 + count(array_filter($counts, static fn (int $count): bool => $count > $votes));
        $tied = count(array_filter($counts, static fn (int $count): bool => $count === $votes)) > 1 ? ' (ex æquo)' : '';

        return $rank === 1
            ? "La salle la plus aimée des {$rooms}{$tied}"
            : "{$rank}e salle la plus aimée sur {$rooms}{$tied}";
    }
}
