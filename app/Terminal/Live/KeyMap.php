<?php

namespace App\Terminal\Live;

use App\Terminal\Canvas;
use InvalidArgumentException;

/**
 * Les touches d'une image live : **une seule liste** sert à l'en-tête `X-Musee-Keys` (lu par le script
 * `/go`) et à la barre de touches affichée en bas du cadre, qui ne peuvent donc pas se contredire.
 *
 * ```php
 * (new KeyMap)->get('left', '/live/annee/2025', '2025')->post('v', '/live/annee/2026/vote', '♥ voter')->quit();
 * // X-Musee-Keys : left=GET:/live/annee/2025 v=POST:/live/annee/2026/vote q=QUIT
 * // barre        : ← 2025   v ♥ voter   q quitter
 * ```
 *
 * Une touche est un caractère ASCII imprimable (ni espace, ni `=`, ni chevron ouvrant) ou l'un des noms
 * `left right up down enter esc`.
 * Une cible est `GET:/chemin`, `POST:/chemin`, `QUIT` (le script sort) ou `RETRY` (il rejoue la dernière requête).
 */
final class KeyMap
{
    public const QUIT = 'QUIT';

    public const RETRY = 'RETRY';

    /**
     * Noms des touches spéciales et leur glyphe dans la barre.
     *
     * @var array<string, string>
     */
    public const NAMED_KEYS = [
        'left' => '←',
        'right' => '→',
        'up' => '↑',
        'down' => '↓',
        'enter' => 'Entrée',
        'esc' => 'Échap',
    ];

    /** @var array<string, array{target: string, label: string}> */
    private array $bindings = [];

    /** @var array<string, string> */
    private array $hints = [];

    public function get(string $key, string $path, string $label): self
    {
        return $this->bind($key, 'GET:'.$path, $label);
    }

    public function post(string $key, string $path, string $label): self
    {
        return $this->bind($key, 'POST:'.$path, $label);
    }

    public function quit(string $key = 'q', string $label = 'quitter'): self
    {
        return $this->bind($key, self::QUIT, $label);
    }

    public function retry(string $key = 'r', string $label = 'réessayer'): self
    {
        return $this->bind($key, self::RETRY, $label);
    }

    /**
     * Une touche gérée par le script lui-même (`:` pour parler) : affichée dans la barre, absente de l'en-tête.
     */
    public function hint(string $key, string $label): self
    {
        $this->hints[$key] = $label;

        return $this;
    }

    /**
     * La cible d'une touche (`GET:/live/aide`, `QUIT`…), `null` si la touche ne fait rien ici.
     */
    public function targetFor(string $key): ?string
    {
        return $this->bindings[$key]['target'] ?? null;
    }

    /**
     * @return array<string, array{target: string, label: string}>
     */
    public function all(): array
    {
        return $this->bindings;
    }

    /**
     * Valeur de l'en-tête `X-Musee-Keys` : `touche=CIBLE` séparés par une espace (vide : le script sort).
     */
    public function header(): string
    {
        $pairs = [];

        foreach ($this->bindings as $key => $binding) {
            $pairs[] = $key.'='.$binding['target'];
        }

        return implode(' ', $pairs);
    }

    /**
     * La barre de touches du bas de l'écran : la touche en gras, puis ce qu'elle fait.
     */
    public function bar(Canvas $canvas): string
    {
        $items = [];

        foreach ($this->bindings as $key => $binding) {
            $items[] = $canvas->bold(self::NAMED_KEYS[$key] ?? $key).' '.$binding['label'];
        }

        foreach ($this->hints as $key => $label) {
            $items[] = $canvas->bold($key).' '.$label;
        }

        return ' '.implode('   ', $items);
    }

    private function bind(string $key, string $target, string $label): self
    {
        $isNamed = isset(self::NAMED_KEYS[$key]);

        if (! $isNamed && preg_match('/^[!-;>-~]$/', $key) !== 1) {
            throw new InvalidArgumentException("Touche live invalide : « {$key} ».");
        }

        if (preg_match('/\s/', $target) === 1) {
            throw new InvalidArgumentException("Cible live invalide (espace) : « {$target} ».");
        }

        $this->bindings[$key] = ['target' => $target, 'label' => $label];

        return $this;
    }
}
