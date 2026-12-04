<?php

namespace App\Terminal\Ui;

use App\Terminal\Canvas;

/**
 * Liste « libellé → commande » : le libellé (≤ 14 colonnes), puis la commande curl à copier.
 *
 * Ce qui se répète s'efface, ce qui change ressort : `curl -sL` et `https://hôte` en `dim`, le
 * chemin (et sa requête) en gras, les options propres à la commande (`-d ""`, `-X POST`) en clair.
 * Une commande n'est **jamais rognée** : si la ligne dépasse `$width`, le libellé passe seul sur
 * sa ligne et la commande seule sur la suivante (avec un retrait plus grand si elle tient).
 *
 * Exemple avec l'URL publique, sans couleurs :
 *
 * ```php
 * CommandList::render($canvas, [
 *     'Le plan' => Commands::curl(['method' => 'GET', 'path' => '/plan']),
 *     'Salle 2026' => Commands::curl(['method' => 'GET', 'path' => '/annee/2026']),
 *     'Voter ♥' => 'curl -sL -d "" '.Commands::baseUrl().'/annee/2026/vote',
 * ]);
 * ```
 *
 * ```text
 *   Le plan     curl -sL https://projet-nuit-info.alwaysdata.net/plan
 *   Salle 2026  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2026
 *   Voter ♥
 *     curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2026/vote
 * ```
 *
 * En `?simple` : une liste à tirets, `- Le plan : curl -sL https://…/plan`.
 */
final class CommandList
{
    /** Largeur maximale de la colonne des libellés. */
    public const LABEL_WIDTH = 14;

    private const GAP = '  ';

    /**
     * Les lignes de la liste, chacune ≤ `$width` colonnes visibles (dès que la commande seule tient).
     *
     * @param  array<string, string>  $commands  libellé => commande complète, ex. `Commands::curl($commande)`
     * @return list<string>
     */
    public static function render(Canvas $canvas, array $commands, int $width = Canvas::WIDTH, string $indent = '  '): array
    {
        if ($canvas->simple) {
            return self::simple($canvas, $commands, $width);
        }

        $labelWidth = 0;

        foreach (array_keys($commands) as $label) {
            $labelColumns = Canvas::width((string) $label);

            if ($labelColumns <= self::LABEL_WIDTH) {
                $labelWidth = max($labelWidth, $labelColumns);
            }
        }

        $lines = [];

        foreach ($commands as $label => $command) {
            $label = (string) $label;
            $styled = self::command($canvas, $command);
            $oneLine = $indent.$canvas->pad($label, $labelWidth).self::GAP.$styled;

            if (Canvas::width($label) <= self::LABEL_WIDTH && Canvas::width($oneLine) <= $width) {
                $lines[] = $oneLine;

                continue;
            }

            $lines[] = $canvas->fit($indent.$label, $width);
            $lines[] = self::commandIndent($indent, $command, $width).$styled;
        }

        return $lines;
    }

    /**
     * Met en forme une commande curl : `curl -sL` et l'hôte en `dim`, le chemin en gras.
     * Une commande qui ne ressemble pas à `curl -sL … https://hôte/chemin` est rendue telle quelle.
     */
    public static function command(Canvas $canvas, string $command): string
    {
        $command = Canvas::stripAnsi($command);

        if (preg_match('~^(curl\s+-sL\s+)(.*?)(https?://[^/\s?#]+)(\S*)(.*)$~u', $command, $parts) !== 1) {
            return $command;
        }

        [, $program, $options, $host, $path, $rest] = $parts;

        $repeated = $options === ''
            ? $canvas->style($program.$host, 'dim')
            : $canvas->style($program, 'dim').$options.$canvas->style($host, 'dim');

        return $repeated.$canvas->style($path, 'bold').$rest;
    }

    /**
     * Liste à tirets du mode `?simple` : `- libellé : commande`, la commande seule à la ligne si besoin.
     *
     * @param  array<string, string>  $commands
     * @return list<string>
     */
    private static function simple(Canvas $canvas, array $commands, int $width): array
    {
        $lines = [];

        foreach ($commands as $label => $command) {
            $line = '- '.$label.' : '.self::command($canvas, $command);

            if (Canvas::width($line) <= $width) {
                $lines[] = $line;

                continue;
            }

            $lines[] = '- '.$label.' :';
            $lines[] = self::command($canvas, $command);
        }

        return $lines;
    }

    /**
     * Retrait de la commande seule sur sa ligne : plus grand que celui du libellé si elle tient,
     * aucun si c'est la seule façon de ne pas la rogner.
     */
    private static function commandIndent(string $indent, string $command, int $width): string
    {
        foreach ([$indent.'  ', $indent, ''] as $candidate) {
            if (Canvas::width($candidate.$command) <= $width) {
                return $candidate;
            }
        }

        return '';
    }
}
