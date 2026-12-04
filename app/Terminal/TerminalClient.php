<?php

namespace App\Terminal;

use Illuminate\Http\Request;

/**
 * Décide si une requête vient d'un terminal (curl, Wget, HTTPie…) plutôt que d'un navigateur (SPEC.md § 9.4).
 */
final class TerminalClient
{
    /**
     * Fragments de User-Agent (en minuscules) des clients en ligne de commande.
     *
     * @var list<string>
     */
    private const USER_AGENTS = ['curl/', 'wget/', 'httpie/', 'xh/', 'libfetch'];

    public static function detect(Request $request): bool
    {
        if ($request->headers->has('X-Inertia')) {
            return false;
        }

        $format = $request->query('format');

        if ($format === 'txt') {
            return true;
        }

        if ($format === 'html') {
            return false;
        }

        $userAgent = strtolower((string) $request->userAgent());

        foreach (self::USER_AGENTS as $fragment) {
            if (str_contains($userAgent, $fragment)) {
                return true;
            }
        }

        return $request->prefers(['text/html', 'text/plain']) === 'text/plain';
    }
}
