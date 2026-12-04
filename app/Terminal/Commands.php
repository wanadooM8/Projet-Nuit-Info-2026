<?php

namespace App\Terminal;

use App\Http\Controllers\Museum\CorridorController;
use Illuminate\Support\Str;

/**
 * Les commandes curl du musée, en un seul endroit (accueil, aide…).
 *
 * Pour ajouter une commande : une entrée dans `DEFINITIONS`. Elle n'apparaît qu'une fois
 * l'écran terminal de sa route créé (`App\Terminal\Screens\{Route}Screen`).
 */
final class Commands
{
    /**
     * @var list<array{route: string, method: 'GET'|'POST', path: string, summary: string, details: string}>
     */
    private const DEFINITIONS = [
        [
            'route' => 'home',
            'method' => 'GET',
            'path' => '',
            'summary' => 'Revenir à l\'accueil',
            'details' => 'Le hall du musée : la présentation et cette liste de commandes.',
        ],
        [
            'route' => 'museum.year',
            'method' => 'GET',
            'path' => '/annee/'.CorridorController::ARRIVAL_YEAR,
            'summary' => 'Entrer dans la salle d\'une année',
            'details' => 'Une salle par année, de 2006 à 2046 : l\'objet exposé, son histoire, '
                .'ce qu\'en dit Kairo. Change l\'année dans l\'adresse.',
        ],
        [
            'route' => 'museum.map',
            'method' => 'GET',
            'path' => '/plan',
            'summary' => 'Le plan du musée',
            'details' => 'Les 41 salles sur une frise, regroupées par époque.',
        ],
        [
            'route' => 'museum.vote',
            'method' => 'POST',
            'path' => '/annee/'.CorridorController::ARRIVAL_YEAR.'/vote',
            'summary' => 'Voter ♥ pour l\'objet d\'une année',
            'details' => 'Ton vote compte aussi sur le site web : le compteur est partagé.',
        ],
        [
            'route' => 'travel',
            'method' => 'GET',
            'path' => '/voyage/2046',
            'summary' => 'Voyager dans le temps',
            'details' => 'Un saut animé vers l\'année choisie. Attention à 2046…',
        ],
        [
            'route' => 'mascot',
            'method' => 'GET',
            'path' => '/mascotte',
            'summary' => 'Parler à Kairo',
            'details' => 'Kairo, ton guide. Serviable en 2006… beaucoup moins en 2046.',
        ],
        [
            'route' => 'shop.index',
            'method' => 'GET',
            'path' => '/boutique',
            'summary' => 'La boutique du musée',
            'details' => 'Les souvenirs du musée, chacun présenté à sa façon.',
        ],
        [
            'route' => 'help',
            'method' => 'GET',
            'path' => '/aide',
            'summary' => 'L\'aide',
            'details' => 'Toutes les commandes expliquées, et les options d\'affichage.',
        ],
    ];

    /**
     * Les commandes dont l'écran terminal existe, dans l'ordre de visite.
     *
     * @return list<array{route: string, method: 'GET'|'POST', path: string, summary: string, details: string}>
     */
    public static function available(): array
    {
        return array_values(array_filter(
            self::DEFINITIONS,
            fn (array $command): bool => self::hasScreen($command['route']),
        ));
    }

    /**
     * La ligne à copier-coller, par exemple `curl -sL https://site/plan`.
     *
     * @param  array{method: 'GET'|'POST', path: string}  $command
     */
    public static function curl(array $command): string
    {
        $method = $command['method'] === 'POST' ? '-X POST ' : '';

        return 'curl -sL '.$method.self::baseUrl().$command['path'];
    }

    public static function baseUrl(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    private static function hasScreen(string $routeName): bool
    {
        $class = 'App\\Terminal\\Screens\\'.Str::studly(str_replace('.', ' ', $routeName)).'Screen';

        return class_exists($class) && is_subclass_of($class, Screen::class);
    }
}
