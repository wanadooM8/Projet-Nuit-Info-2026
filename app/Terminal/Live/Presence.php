<?php

namespace App\Terminal\Live;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Qui visite le musée en direct (spec live § 6) : à chaque requête live, le cache retient
 * `session → [année, horodatage]` sous un verrou, et oublie les visiteurs muets depuis 120 s.
 */
final class Presence
{
    private const CACHE_KEY = 'live.presence';

    private const LOCK_KEY = 'live.presence.lock';

    /** Un visiteur sans requête depuis ce délai a quitté le musée (le script rafraîchit toutes les 10 s). */
    public const TTL_SECONDS = 120;

    /**
     * Marque ce visiteur dans une salle (`null` : ailleurs dans le musée) et compte les présents.
     *
     * @return array{total: int, here: int}
     */
    public static function touch(Request $request, ?int $year): array
    {
        $id = $request->hasSession() ? $request->session()->getId() : (string) $request->ip();
        $now = now()->getTimestamp();

        try {
            /** @var array<string, array{0: int|null, 1: int}> $visitors */
            $visitors = Cache::lock(self::LOCK_KEY, 5)->block(2, static function () use ($id, $year, $now): array {
                $visitors = self::visitors();
                $visitors = array_filter($visitors, static fn (array $visit): bool => $now - $visit[1] < self::TTL_SECONDS);
                $visitors[$id] = [$year, $now];
                Cache::put(self::CACHE_KEY, $visitors, self::TTL_SECONDS * 2);

                return $visitors;
            });
        } catch (LockTimeoutException) {
            $visitors = [$id => [$year, $now]];
        }

        return [
            'total' => count($visitors),
            'here' => $year === null ? 0 : count(array_filter($visitors, static fn (array $visit): bool => $visit[0] === $year)),
        ];
    }

    /**
     * « 3 visiteurs · 2 ici » pour le cadre, rien quand le visiteur est seul.
     *
     * @param  array{total: int, here: int}  $counts
     */
    public static function label(array $counts): string
    {
        if ($counts['total'] <= 1) {
            return '';
        }

        return $counts['total'].' visiteurs'.($counts['here'] > 1 ? ' · '.$counts['here'].' ici' : '');
    }

    /**
     * @return array<string, array{0: int|null, 1: int}>
     */
    private static function visitors(): array
    {
        $visitors = Cache::get(self::CACHE_KEY, []);

        return is_array($visitors) ? $visitors : [];
    }
}
