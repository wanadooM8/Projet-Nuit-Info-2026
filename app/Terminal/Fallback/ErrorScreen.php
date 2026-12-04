<?php

namespace App\Terminal\Fallback;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\BigDigits;
use App\Terminal\Ui\Columns;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Erreurs HTTP (404, 405, 419, 429, 500…) expliquées en texte au client terminal : bandeau, statut en
 * grands chiffres, Kairo qui aide, et toujours la commande pour repartir (le bas de l'écran suffit seul).
 *
 * Construit sans conteneur par le middleware (`new ErrorScreen`) : composants statiques uniquement,
 * et un écran de secours sans fioritures si le rendu complet échoue.
 *
 * `/annee/1999` sans couleurs :
 *
 * ```text
 *  Salle introuvable · 404                     Le Musée des Réussites · 2006 → 2046
 * ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
 *
 *   █ █ █▀█ █ █    Il n'y a pas de salle 1999 : le musée commence en 2006. La
 *   ▀▀█ █ █ ▀▀█    salle la plus proche est juste en dessous.
 *     ▀ ▀▀▀   ▀
 * …Kairo (petit) et sa bulle…
 *   Salle 2006  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2006
 *   Accueil     curl -sL https://projet-nuit-info.alwaysdata.net
 *   Aide        curl -sL https://projet-nuit-info.alwaysdata.net/aide
 * ```
 */
final class ErrorScreen implements Screen
{
    /** Largeur réservée aux grands chiffres du statut (3 chiffres et la marge du fond). */
    private const DIGITS_COLUMN = 15;

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $status = $original->getStatusCode();
        [$title, $message] = $this->describe($status);

        try {
            return $canvas->render($this->screen($canvas, $request, $status, $title, $message));
        } catch (Throwable) {
            return $canvas->render([
                '',
                $canvas->bold($title.' · '.$status),
                ...$canvas->wrap($message),
                '',
                '  Retour à l\'accueil : curl -sL '.$request->root(),
                '',
            ]);
        }
    }

    /**
     * @return list<string>
     */
    private function screen(Canvas $canvas, Request $request, int $status, string $title, string $message): array
    {
        $base = Commands::baseUrl();
        $year = $this->requestedYear($request);
        $commands = [];
        $kairo = $this->kairoLine($status);

        if ($status === 404 && $year !== null) {
            $nearest = max(ExhibitRepository::MIN_YEAR, min(ExhibitRepository::MAX_YEAR, $year));
            [$message, $kairo] = match (true) {
                $year < ExhibitRepository::MIN_YEAR => [
                    "Il n'y a pas de salle {$year} : le musée commence en {$nearest}. La salle la plus proche est juste en dessous.",
                    "{$year} ? Pas dans ma collection. Essaie {$nearest} : c'est la salle la plus proche.",
                ],
                $year > ExhibitRepository::MAX_YEAR => [
                    "Il n'y a pas de salle {$year} : le musée s'arrête en {$nearest}. La salle la plus proche est juste en dessous.",
                    "{$year} ? Même moi, je ne suis pas encore allé si loin. Essaie {$nearest}.",
                ],
                default => [
                    "Cette adresse n'existe pas, mais la salle {$year} est bien ouverte : sa commande est juste en dessous.",
                    "Presque ! La salle {$year} existe, il suffit de la bonne commande.",
                ],
            };
            $commands["Salle {$nearest}"] = "curl -sL {$base}/annee/{$nearest}";
        }

        if ($status === 405 && $year !== null && str_ends_with($request->path(), '/vote')) {
            $message = 'Pour voter, curl doit envoyer un POST (l\'option -d ""). La bonne commande est juste en dessous.';
            $commands['Voter ♥'] = "curl -sL -d \"\" {$base}/annee/{$year}/vote";
        }

        $commands['Accueil'] = "curl -sL {$base}";
        $commands['Aide'] = "curl -sL {$base}/aide";

        $digits = BigDigits::render($canvas, (string) $status, 'bold fg:cream bg:ink', 1);
        $text = $canvas->wrap($message, Canvas::WIDTH - self::DIGITS_COLUMN - 2);

        return [
            ...Band::plain($canvas, $title.' · '.$status, 'Le Musée des Réussites · 2006 → 2046', 'ink', 'cream'),
            '',
            ...Columns::pair($canvas, array_map(static fn (string $line): string => '  '.$line, $digits), $text, self::DIGITS_COLUMN),
            '',
            ...Kairo::says($canvas, $kairo, 0),
            '',
            ...CommandList::render($canvas, $commands),
            '',
        ];
    }

    /**
     * L'année demandée par l'adresse (`/annee/1999`, `/1999`, `/annee/2050/vote`), sinon `null`.
     */
    private function requestedYear(Request $request): ?int
    {
        return preg_match('#^(?:annee/)?(\d{1,6})(?:/vote)?$#', $request->path(), $matches) === 1
            ? (int) $matches[1]
            : null;
    }

    /**
     * Ce que dit Kairo : des répliques écrites pour le terminal (celles du site parlent de la touche M).
     */
    private function kairoLine(int $status): string
    {
        return match (true) {
            $status === 404 => 'Je ne trouve pas cette adresse. Une salle, c\'est une année : l\'accueil te montre comment y aller.',
            $status === 405 => 'Cette adresse existe, mais pas avec cette commande. La bonne est juste en dessous.',
            $status === 419 => 'Ta visite a expiré. Reviens par l\'accueil, je t\'attends.',
            $status === 429 => 'Doucement ! Je compte les requêtes, tu sais. Attends une minute, puis réessaie.',
            $status >= 500 => 'Le musée a trébuché, pas toi. Réessaie dans un instant, je range les débris.',
            default => 'Quelque chose a coincé. L\'accueil, lui, marche toujours.',
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function describe(int $status): array
    {
        return match (true) {
            $status === 404 => ['Salle introuvable', 'Cette salle n\'existe pas (ou pas encore). Les années exposées vont de 2006 à 2046.'],
            $status === 405 => ['Méthode refusée', 'Cette adresse ne s\'utilise pas comme ça. Consulte l\'aide pour la bonne commande.'],
            $status === 419 => ['Session expirée', 'Ta visite a expiré. Recommence depuis l\'accueil.'],
            $status === 429 => ['Doucement !', 'Trop de requêtes d\'un coup. Respire, puis réessaie dans un instant.'],
            $status >= 500 => ['Le musée a trébuché', 'Une erreur est survenue de notre côté. Réessaie dans un instant.'],
            default => ['Erreur', 'La requête n\'a pas pu aboutir.'],
        };
    }
}
