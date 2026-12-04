<?php

namespace App\Terminal\Screens;

use App\Models\ExhibitVote;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Confirmation d'un vote ♥ effectué depuis un client terminal (`/annee/{year}/vote`).
 */
final class MuseumVoteScreen implements Screen
{
    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): Response
    {
        $canvas = Canvas::forRequest($request);
        $year = (int) $request->route('year');

        $exhibit = $this->exhibits->find($year);
        $malice = $this->exhibits->maliceFor($year);
        $count = (int) (ExhibitVote::query()->where('year', $year)->value('count') ?? 0);
        $root = $request->root();

        $lines = [
            '',
            $canvas->title("♥ Vote enregistré · {$exhibit->year}"),
            $canvas->center($canvas->style("{$exhibit->emoji} {$exhibit->title}", 'bold')),
            '',
            $canvas->box(
                "Nouveau total pour {$exhibit->year} : {$count} ♥",
                'Merci pour votre participation',
            ),
            '',
            ...$this->kairoBox($canvas, $malice),
            '',
            $canvas->rule('─'),
            $canvas->bold('Navigation'),
            '  ← Retour à la salle :',
            '    '.$canvas->style("curl -sL {$root}/annee/{$year}", 'cyan'),
            '  ☰ Plan du musée :',
            '    '.$canvas->style("curl -sL {$root}/plan", 'cyan'),
            '',
        ];

        return new Response($canvas->render($lines), Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * @return list<string>
     */
    private function kairoBox(Canvas $canvas, int $malice): array
    {
        [$label, $style] = match (true) {
            $malice <= 0 => ['Kairo · serviable', 'cyan'],
            $malice === 1 => ['Kairo · taquine', 'green'],
            $malice === 2 => ['Kairo · malicieuse', 'yellow'],
            $malice === 3 => ['Kairo · sournoise', 'magenta'],
            $malice === 4 => ['Kairo · menaçante', 'red'],
            default => ['Kairo · PRISE DE CONTRÔLE', 'bold red'],
        };

        $comment = $this->kairoVoteLine($malice);

        $wrapped = array_map(
            static fn (string $line): string => $canvas->style($line, $style),
            $canvas->wrap($comment, Canvas::WIDTH - 4),
        );

        return $canvas->box($wrapped, $label);
    }

    private function kairoVoteLine(int $malice): string
    {
        $fallback = 'Merci pour ton ♥ ! Ton vote est bien enregistré.';
        $path = resource_path('content/mascot/lines.json');

        if (! File::isFile($path)) {
            return $fallback;
        }

        $decoded = json_decode((string) File::get($path), true);

        if (! is_array($decoded)) {
            return $fallback;
        }

        $bucket = $decoded['contexts']['success.vote'][(string) $malice] ?? null;

        if (! is_array($bucket) || $bucket === []) {
            return $fallback;
        }

        $candidates = array_values(array_filter($bucket, 'is_string'));

        if ($candidates === []) {
            return $fallback;
        }

        return $candidates[array_rand($candidates)];
    }
}
