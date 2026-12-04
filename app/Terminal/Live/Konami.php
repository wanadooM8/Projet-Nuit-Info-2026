<?php

namespace App\Terminal\Live;

use App\Terminal\Canvas;
use App\Terminal\Ui\Kairo;
use Illuminate\Http\Request;

/**
 * Le code Konami (↑↑↓↓←→←→ b a) : les 10 dernières touches (`X-Musee-Touche`) sont gardées en session ;
 * on peut aussi taper `konami` après `:`. Kairo réagit selon sa malice (`terminal.chat.konami`).
 */
final class Konami
{
    /** @var list<string> */
    public const SEQUENCE = ['up', 'up', 'down', 'down', 'left', 'right', 'left', 'right', 'b', 'a'];

    private const SESSION_KEY = 'live.touches';

    /**
     * Garde la touche qui a mené ici ; `true` si les dernières touches forment le code (puis on oublie).
     */
    public static function record(Request $request): bool
    {
        $key = (string) $request->headers->get('X-Musee-Touche', '');

        if ($key === '' || ! $request->hasSession()) {
            return false;
        }

        $history = $request->session()->get(self::SESSION_KEY, []);
        $keys = array_slice([...(is_array($history) ? array_values($history) : []), $key], -count(self::SEQUENCE));

        if ($keys === self::SEQUENCE) {
            $request->session()->forget(self::SESSION_KEY);

            return true;
        }

        $request->session()->put(self::SESSION_KEY, $keys);

        return false;
    }

    /**
     * Kairo réagit au code (bulle à côté du petit sablier).
     *
     * @return list<string>
     */
    public static function reaction(Canvas $canvas, int $malice): array
    {
        $line = Kairo::line('terminal.chat.konami', $malice) ?? 'Le code Konami ! Je t\'ai vu.';

        return array_map(static fn (string $row): string => '   '.$row, Kairo::says($canvas, $line, $malice, 76));
    }
}
