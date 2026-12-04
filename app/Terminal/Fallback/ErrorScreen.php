<?php

namespace App\Terminal\Fallback;

use App\Terminal\Canvas;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Erreurs HTTP (404, 419, 429, 500…) expliquées en texte au client terminal.
 */
final class ErrorScreen implements Screen
{
    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $status = $original->getStatusCode();
        [$title, $message] = $this->describe($status);

        return $canvas->render([
            '',
            $canvas->box($message, $title.' · '.$status),
            '',
            '  Retour à l\'accueil : '.$canvas->style('curl -sL '.$request->root(), 'cyan'),
            '',
        ]);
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
