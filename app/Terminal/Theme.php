<?php

namespace App\Terminal;

use InvalidArgumentException;

/**
 * Palette du musée en terminal (design.md § 12) : chaque jeton reprend une couleur de
 * `resources/css/eras.css`, avec son indice xterm-256 et un repli parmi les 16 couleurs ANSI.
 *
 * S'utilise à travers `Canvas::style()` : `$canvas->style('2006 – 2015', 'bold fg:era1-on bg:era1')`.
 * Seule exception à eras.css : `alert`, le rouge du terminal lui-même (SGR 31/41), réservé à la
 * prise de contrôle de 2046 — c'est la machine qui parle, pas le musée.
 */
final class Theme
{
    /**
     * Jeton => [hexa d'eras.css (null : couleur du terminal), indice xterm-256 (null : repli seul),
     * indice 0–15 du repli ANSI].
     *
     * Indices 256 : plus proche voisin en CIELAB, ajusté pour le contraste des bandeaux (texte
     * `eraN-on` sur fond `eraN` ≥ 4,5:1) : era2 17 plutôt que 60, era3 130 plutôt que 173.
     *
     * @var array<string, array{0: string|null, 1: int|null, 2: int}>
     */
    private const TOKENS = [
        'ink' => ['#2b2233', 235, 0],
        'cream' => ['#fbf6ea', 255, 15],
        'love' => ['#ff4fa0', 205, 13],
        'alert' => [null, null, 1],

        'era1' => ['#8e3b6e', 132, 5],
        'era1-on' => ['#ffffff', 231, 15],
        'era1-accent' => ['#e9a23b', 215, 3],
        'era1-accent2' => ['#e9a23b', 215, 3],
        'era1-plaque' => ['#e9c46a', 179, 3],
        'era1-pod-top' => ['#d9a56b', 180, 11],
        'era1-pod-body' => ['#b9824f', 137, 3],

        'era2' => ['#1c1a4a', 17, 6],
        'era2-on' => ['#3fe0e0', 44, 0],
        'era2-accent' => ['#3fe0e0', 44, 14],
        'era2-accent2' => ['#ff4fa0', 205, 13],
        'era2-plaque' => ['#3fe0e0', 44, 6],
        'era2-pod-top' => ['#2a2470', 61, 12],
        'era2-pod-body' => ['#1c1a4a', 17, 4],

        'era3' => ['#b4532f', 130, 3],
        'era3-on' => ['#ffffff', 231, 0],
        'era3-accent' => ['#4f9a3e', 71, 2],
        'era3-accent2' => ['#f2c94c', 221, 11],
        'era3-plaque' => ['#fbf6ea', 255, 15],
        'era3-pod-top' => ['#d9703f', 173, 11],
        'era3-pod-body' => ['#b4532f', 130, 3],

        'era4' => ['#2f7a4a', 29, 2],
        'era4-on' => ['#ffffff', 231, 0],
        'era4-accent' => ['#4a8a3c', 71, 2],
        'era4-accent2' => ['#e9c46a', 179, 3],
        'era4-plaque' => ['#e9c46a', 179, 3],
        'era4-pod-top' => ['#fbf6ea', 255, 15],
        'era4-pod-body' => ['#efe9dc', 254, 7],
    ];

    /**
     * Rôles déclinés pour chaque époque (`eraN`, `eraN-on`…).
     *
     * @var list<string>
     */
    public const ERA_ROLES = ['', 'on', 'accent', 'accent2', 'plaque', 'pod-top', 'pod-body'];

    /**
     * @return list<string>
     */
    public static function tokens(): array
    {
        return array_keys(self::TOKENS);
    }

    public static function has(string $token): bool
    {
        return isset(self::TOKENS[$token]);
    }

    /**
     * Couleur d'eras.css du jeton (`#rrggbb`), ou null pour `alert` (rouge du terminal).
     */
    public static function hex(string $token): ?string
    {
        return self::definition($token)[0];
    }

    /**
     * Indice xterm-256 (16–255), ou null quand le jeton n'a que son repli ANSI (`alert`).
     */
    public static function xterm(string $token): ?int
    {
        return self::definition($token)[1];
    }

    /**
     * Indice 0–15 de la couleur ANSI de repli (0 noir, 1 rouge… 8–15 versions vives).
     */
    public static function ansi16(string $token): int
    {
        return self::definition($token)[2];
    }

    /**
     * Paramètres SGR du jeton : `38;5;132` (256 couleurs), `35` (16 couleurs), `48;5;…`/`45` en fond.
     */
    public static function sgr(string $token, bool $background = false, int $palette = 256): string
    {
        $xterm = self::xterm($token);

        if ($palette >= 256 && $xterm !== null) {
            return ($background ? '48;5;' : '38;5;').$xterm;
        }

        $ansi = self::ansi16($token);

        return (string) (($ansi < 8 ? ($background ? 40 : 30) : ($background ? 100 : 90)) + $ansi % 8);
    }

    /**
     * Nom du jeton d'une époque : `eraToken(2, 'on')` => `era2-on`, `eraToken(3)` => `era3`.
     */
    public static function eraToken(int $era, string $role = ''): string
    {
        $era = max(1, min(4, $era));

        if (! in_array($role, self::ERA_ROLES, true)) {
            throw new InvalidArgumentException("Rôle de couleur d'époque inconnu : {$role}");
        }

        return $role === '' ? "era{$era}" : "era{$era}-{$role}";
    }

    /**
     * @return array{0: string|null, 1: int|null, 2: int}
     */
    private static function definition(string $token): array
    {
        return self::TOKENS[$token] ?? throw new InvalidArgumentException("Jeton de couleur inconnu : {$token}");
    }
}
