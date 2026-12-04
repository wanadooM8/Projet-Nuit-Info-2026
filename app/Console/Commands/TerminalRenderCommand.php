<?php

namespace App\Console\Commands;

use App\Museum\ExhibitRepository;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite as ViteFacade;
use Illuminate\Support\HtmlString;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rend un écran du musée exactement comme `curl -sL` le reçoit, sans serveur : la requête (User-Agent
 * `curl/8`) traverse le noyau HTTP de l'application. `--html` écrit la « copie du jury » : seules les
 * séquences SGR y sont rendues, sur fond sombre et sur fond clair côte à côte ; toute autre séquence
 * (effacement, curseur, OSC) ou caractère de contrôle y apparaît en rouge.
 *
 *     php artisan terminal:render /annee/2012
 *     php artisan terminal:render /plan --nocolor
 *     php artisan terminal:render /annee/2012 --couleurs=16 --html=storage/app/copie.html
 *     php artisan terminal:render /annee/2012/vote --post
 *     php artisan terminal:render --tout --html=storage/app/copie.html
 */
class TerminalRenderCommand extends Command
{
    public const USER_AGENT = 'curl/8.5.0';

    /** Une année par humeur de Kairo (malice 0 à 5, resources/content/eras.json). */
    public const MASCOT_YEARS = [2006, 2016, 2026, 2036, 2042, 2046];

    /** L'URL mal tapée la plus probable : une année hors du musée. */
    public const NOT_FOUND_PATH = '/annee/2050';

    private const MAX_REDIRECTS = 5;

    /** Palette 16 couleurs de xterm, utilisée par les codes 30–37, 90–97, 40–47 et 100–107. */
    private const PALETTE_16 = [
        '#000000', '#cd0000', '#00cd00', '#cdcd00', '#0000ee', '#cd00cd', '#00cdcd', '#e5e5e5',
        '#7f7f7f', '#ff0000', '#00ff00', '#ffff00', '#5c5cff', '#ff00ff', '#00ffff', '#ffffff',
    ];

    /** @var array{bold: bool, dim: bool, italic: bool, underline: bool, inverse: bool, fg: ?string, bg: ?string} */
    private const PLAIN = ['bold' => false, 'dim' => false, 'italic' => false, 'underline' => false, 'inverse' => false, 'fg' => null, 'bg' => null];

    protected $signature = 'terminal:render
        {chemin=/ : Chemin à rendre, requête comprise (ex. /annee/2012, "/mascotte?annee=2046")}
        {--post : Envoie un POST comme curl -d "" (voter ♥ modifie la base locale)}
        {--nocolor : Sans couleurs, comme ?nocolor}
        {--couleurs= : Palette demandée, comme ?couleurs= (ex. 16)}
        {--html= : Écrit aussi la copie du jury en HTML (fond sombre et fond clair côte à côte)}
        {--tout : Tous les écrans : accueil, aide, plan, 41 salles, Kairo aux 6 malices, 2 voyages, un 404}';

    protected $description = 'Rend un écran du musée comme curl, sans serveur (--html : copie du jury)';

    /**
     * Tous les écrans du parcours curl, dans l'ordre de visite (`--tout`, AllScreensInvariantsTest).
     *
     * @return list<string>
     */
    public static function allScreens(): array
    {
        return [
            '/',
            '/aide',
            '/plan',
            ...array_map(static fn (int $year): string => "/annee/{$year}", range(ExhibitRepository::MIN_YEAR, ExhibitRepository::MAX_YEAR)),
            ...array_map(static fn (int $year): string => "/mascotte?annee={$year}", self::MASCOT_YEARS),
            '/voyage/2030',
            '/voyage/2046',
            self::NOT_FOUND_PATH,
        ];
    }

    public function handle(HttpKernel $kernel): int
    {
        $this->silenceVite();

        $all = (bool) $this->option('tout');
        $paths = $all ? self::allScreens() : [(string) $this->argument('chemin')];
        $method = $this->option('post') && ! $all ? 'POST' : 'GET';
        $screens = [];

        // Sortie brute, sous le style de la console : laravel/pao « nettoie » la sortie d'artisan quand un
        // agent IA la lance (traits de cadre retirés) ; ici chaque octet compte.
        $raw = $this->output->getOutput();

        foreach ($paths as $path) {
            [$status, $content] = $this->fetch($kernel, $method, $this->withQuery($path));
            $label = "{$method} {$path} · {$status}";
            $screens[] = ['label' => $label, 'content' => $content];

            if ($all) {
                $raw->write("\n── {$label} ──\n", false, OutputInterface::OUTPUT_RAW);
            }

            $raw->write($content, false, OutputInterface::OUTPUT_RAW);
        }

        $htmlPath = $this->option('html');

        if (is_string($htmlPath) && $htmlPath !== '') {
            file_put_contents($htmlPath, self::toHtml($screens));
            $this->output->getErrorStyle()->writeln("Copie du jury : {$htmlPath}");
        }

        return self::SUCCESS;
    }

    /**
     * Statut et corps reçus par curl -sL : redirections suivies, flux (voyage) lu jusqu'au bout.
     *
     * @return array{int, string}
     */
    private function fetch(HttpKernel $kernel, string $method, string $uri): array
    {
        $root = rtrim((string) config('app.url'), '/');
        $target = str_starts_with($uri, 'http') ? $uri : $root.'/'.ltrim($uri, '/');

        for ($redirects = 0; ; $redirects++) {
            $request = Request::create($target, $method, server: [
                'HTTP_USER_AGENT' => self::USER_AGENT,
                'HTTP_ACCEPT' => '*/*',
            ]);

            $response = $kernel->handle($request);
            $content = self::contentOf($response);
            $kernel->terminate($request, $response);

            $location = $response->headers->get('Location');

            if (! $response->isRedirection() || $location === null || $redirects >= self::MAX_REDIRECTS) {
                return [$response->getStatusCode(), $content];
            }

            // Comme curl -L : après un 301, 302 ou 303, la requête suivante est un GET.
            $method = in_array($response->getStatusCode(), [307, 308], true) ? $method : 'GET';
            $target = $location;
        }
    }

    private static function contentOf(Response $response): string
    {
        if (! $response instanceof StreamedResponse) {
            return (string) $response->getContent();
        }

        $captured = '';

        ob_start(static function (string $chunk) use (&$captured): string {
            $captured .= $chunk;

            return '';
        });

        try {
            $response->sendContent();
        } finally {
            ob_end_clean();
        }

        return $captured;
    }

    private function withQuery(string $path): string
    {
        $colors = $this->option('couleurs');
        $parameters = array_values(array_filter([
            $this->option('nocolor') ? 'nocolor' : '',
            is_string($colors) && $colors !== '' ? 'couleurs='.rawurlencode($colors) : '',
        ]));

        if ($parameters === []) {
            return $path;
        }

        return $path.(str_contains($path, '?') ? '&' : '?').implode('&', $parameters);
    }

    /**
     * La page web est jetée pour un client terminal : inutile d'exiger le manifeste Vite (npm run build).
     */
    private function silenceVite(): void
    {
        ViteFacade::clearResolvedInstance();

        $this->laravel->instance(Vite::class, new class extends Vite
        {
            public function __invoke($entrypoints, $buildDirectory = null): HtmlString
            {
                return new HtmlString('');
            }

            public function reactRefresh(): ?HtmlString
            {
                return null;
            }
        });
    }

    /**
     * Copie du jury : chaque écran deux fois, sur fond sombre et sur fond clair.
     *
     * @param  list<array{label: string, content: string}>  $screens
     */
    public static function toHtml(array $screens): string
    {
        $sections = '';

        foreach ($screens as $screen) {
            $label = htmlspecialchars($screen['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $body = self::ansiToHtml($screen['content']);
            $sections .= "<section>\n<h2>{$label}</h2>\n<div class=\"pair\">\n"
                ."<pre class=\"dark\">\n{$body}</pre>\n<pre class=\"light\">\n{$body}</pre>\n</div>\n</section>\n";
        }

        return <<<HTML
            <!doctype html>
            <html lang="fr">
            <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Copie du jury — curl</title>
            <style>
            body { margin: 0; padding: 16px; background: #8a8a8a; color: #111; font: 14px/1.4 system-ui, sans-serif; }
            h1 { font-size: 18px; margin: 0 0 4px; }
            h2 { font: 600 13px/1.4 ui-monospace, monospace; margin: 24px 0 8px; }
            .pair { display: flex; flex-wrap: wrap; gap: 16px; }
            pre { margin: 0; padding: 12px 16px; width: 80ch; overflow-x: auto; white-space: pre; color: var(--fg); background: var(--bg);
                  font: 14px/1.2 "DejaVu Sans Mono", "Noto Sans Mono", Menlo, Consolas, "Courier New", monospace; }
            .dark { --fg: #d9d9d9; --bg: #161616; }
            .light { --fg: #1d1d1d; --bg: #ffffff; }
            .bad { color: #ffffff; background: #d00000; font-weight: bold; }
            </style>
            </head>
            <body>
            <h1>Copie du jury — sortie curl, seules les couleurs (SGR) sont rendues</h1>
            <p>Fond sombre à gauche, fond clair à droite. Une séquence non SGR ou un caractère de contrôle apparaît <span class="bad">en rouge</span>.</p>
            {$sections}</body>
            </html>

            HTML;
    }

    /**
     * Texte ANSI → HTML : gras, atténué, italique, souligné, inversé, 16 / 256 couleurs et RVB,
     * premier plan et fond. Le reste est montré en rouge, visible.
     */
    private static function ansiToHtml(string $text): string
    {
        $tokens = preg_split(
            '/(\e\[[0-9;:]*m|\e(?:\[[0-9;?]*[ -\/]*[@-~]|\][^\x07\e]*(?:\x07|\e\\\\)?|[\s\S])?|[\x00-\x08\x0b-\x1a\x1c-\x1f\x7f])/',
            $text,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
        ) ?: [];

        $state = self::PLAIN;
        $html = '';

        foreach ($tokens as $token) {
            if (preg_match('/^\e\[([0-9;:]*)m$/', $token, $match) === 1) {
                $state = self::applySgr($state, $match[1]);

                continue;
            }

            if (preg_match('/^[\x00-\x08\x0b-\x1f\x7f]/', $token) === 1) {
                $visible = (string) preg_replace_callback(
                    '/[\x00-\x1f\x7f]/',
                    static fn (array $control): string => mb_chr($control[0] === "\x7f" ? 0x2421 : 0x2400 + ord($control[0]), 'UTF-8'),
                    $token,
                );
                $html .= '<span class="bad" title="séquence non SGR">'.htmlspecialchars($visible, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</span>';

                continue;
            }

            $escaped = htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $css = self::css($state);
            $html .= $css === '' ? $escaped : "<span style=\"{$css}\">{$escaped}</span>";
        }

        return $html;
    }

    /**
     * @param  array{bold: bool, dim: bool, italic: bool, underline: bool, inverse: bool, fg: ?string, bg: ?string}  $state
     * @return array{bold: bool, dim: bool, italic: bool, underline: bool, inverse: bool, fg: ?string, bg: ?string}
     */
    private static function applySgr(array $state, string $parameters): array
    {
        $codes = array_map('intval', explode(';', str_replace(':', ';', $parameters === '' ? '0' : $parameters)));
        $count = count($codes);

        for ($index = 0; $index < $count; $index++) {
            $code = $codes[$index];

            if ($code === 38 || $code === 48) {
                $target = $code === 38 ? 'fg' : 'bg';
                $mode = $codes[$index + 1] ?? null;

                if ($mode === 5) {
                    $state[$target] = self::color256($codes[$index + 2] ?? 0);
                    $index += 2;
                } elseif ($mode === 2) {
                    $state[$target] = sprintf('#%02x%02x%02x', ...array_map(
                        static fn (int $channel): int => max(0, min(255, $channel)),
                        [$codes[$index + 2] ?? 0, $codes[$index + 3] ?? 0, $codes[$index + 4] ?? 0],
                    ));
                    $index += 4;
                }

                continue;
            }

            $state = match (true) {
                $code === 0 => self::PLAIN,
                $code === 1 => [...$state, 'bold' => true],
                $code === 2 => [...$state, 'dim' => true],
                $code === 3 => [...$state, 'italic' => true],
                $code === 4 => [...$state, 'underline' => true],
                $code === 7 => [...$state, 'inverse' => true],
                $code === 22 => [...$state, 'bold' => false, 'dim' => false],
                $code === 23 => [...$state, 'italic' => false],
                $code === 24 => [...$state, 'underline' => false],
                $code === 27 => [...$state, 'inverse' => false],
                $code >= 30 && $code <= 37 => [...$state, 'fg' => self::PALETTE_16[$code - 30]],
                $code >= 90 && $code <= 97 => [...$state, 'fg' => self::PALETTE_16[$code - 90 + 8]],
                $code === 39 => [...$state, 'fg' => null],
                $code >= 40 && $code <= 47 => [...$state, 'bg' => self::PALETTE_16[$code - 40]],
                $code >= 100 && $code <= 107 => [...$state, 'bg' => self::PALETTE_16[$code - 100 + 8]],
                $code === 49 => [...$state, 'bg' => null],
                default => $state,
            };
        }

        return $state;
    }

    private static function color256(int $index): string
    {
        $index = max(0, min(255, $index));

        if ($index < 16) {
            return self::PALETTE_16[$index];
        }

        if ($index >= 232) {
            $gray = 8 + 10 * ($index - 232);

            return sprintf('#%02x%02x%02x', $gray, $gray, $gray);
        }

        $levels = [0, 95, 135, 175, 215, 255];
        $cube = $index - 16;

        return sprintf('#%02x%02x%02x', $levels[intdiv($cube, 36)], $levels[intdiv($cube, 6) % 6], $levels[$cube % 6]);
    }

    /**
     * @param  array{bold: bool, dim: bool, italic: bool, underline: bool, inverse: bool, fg: ?string, bg: ?string}  $state
     */
    private static function css(array $state): string
    {
        $foreground = $state['fg'];
        $background = $state['bg'];

        if ($state['inverse']) {
            [$foreground, $background] = [$background ?? 'var(--bg)', $foreground ?? 'var(--fg)'];
        }

        $rules = [];

        if ($state['dim']) {
            $rules[] = 'color:color-mix(in srgb, '.($foreground ?? 'var(--fg)').' 55%, transparent)';
        } elseif ($foreground !== null) {
            $rules[] = "color:{$foreground}";
        }

        if ($background !== null) {
            $rules[] = "background:{$background}";
        }

        if ($state['bold']) {
            $rules[] = 'font-weight:bold';
        }

        if ($state['italic']) {
            $rules[] = 'font-style:italic';
        }

        if ($state['underline']) {
            $rules[] = 'text-decoration:underline';
        }

        return implode(';', $rules);
    }
}
