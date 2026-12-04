<?php

namespace Tests\Feature\Terminal;

use App\Museum\Era;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\Columns;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Sticker;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Briques de mise en page des écrans curl (« Curl joli », TRM-11) : largeurs exactes avec et sans
 * couleurs, ombre du sticker alignée, aucune séquence ESC sans couleurs, commandes jamais rognées.
 */
class UiLayoutTest extends TestCase
{
    private const PUBLIC_ROOT = 'https://projet-nuit-info.alwaysdata.net';

    /**
     * @return array<string, array{bool}>
     */
    public static function colorModes(): array
    {
        return ['avec couleurs' => [true], 'sans couleurs' => [false]];
    }

    #[DataProvider('colorModes')]
    public function test_era_band_fills_the_width_with_label_dial_and_right_text(bool $colors): void
    {
        $canvas = new Canvas($colors);

        foreach ($this->eras() as $era) {
            foreach ([80, 64] as $width) {
                $band = Band::era($canvas, $era, "{$era->startYear} · objet réel", $width);

                $this->assertCount($colors ? 1 : 2, $band);
                $this->assertExactWidth($band, $width);

                $text = Canvas::stripAnsi($band[0]);
                $this->assertStringStartsWith(" ÉPOQUE {$era->id} · {$era->name}", $text);
                $this->assertStringEndsWith(Band::dial($era->id)."  {$era->startYear} · objet réel ", $text);
            }
        }

        $this->assertSame('● ○ ○ ○', Band::dial(1));
        $this->assertSame('○ ○ ● ○', Band::dial(3));
    }

    public function test_era_band_without_colors_stays_a_band_and_has_no_escape(): void
    {
        $band = Band::era(new Canvas(false), $this->eras()[1], '2012 · objet réel');

        $this->assertSame(
            ' ÉPOQUE 1 · L\'écran partout · 2006–2015              ● ○ ○ ○  2012 · objet réel ',
            $band[0],
        );
        $this->assertSame(str_repeat('▀', 80), $band[1]);
        $this->assertNoEscape($band);
    }

    public function test_era_band_drops_the_years_then_the_name_before_cutting_the_right_side(): void
    {
        $canvas = new Canvas(false);
        $era = $this->eras()[3];

        $medium = Canvas::stripAnsi(Band::era($canvas, $era, '2030 · objet imaginé', 64)[0]);
        $this->assertStringStartsWith(' ÉPOQUE 3 · La ville qui cultive ', $medium);
        $this->assertStringNotContainsString('2026–2035', $medium);

        $narrow = Band::era($canvas, $era, '2030 · objet imaginé', 42);
        $this->assertExactWidth($narrow, 42);
        $this->assertSame(' ÉPOQUE 3'.str_repeat(' ', 3).'○ ○ ● ○  2030 · objet imaginé ', $narrow[0]);
    }

    #[DataProvider('colorModes')]
    public function test_plain_band_fills_the_width(bool $colors): void
    {
        $band = Band::plain(new Canvas($colors), 'LE MUSÉE DES RÉUSSITES', '2006 → 2046', 'ink', 'cream', 60);

        $this->assertExactWidth($band, 60);
        $this->assertSame(
            ' LE MUSÉE DES RÉUSSITES                         2006 → 2046 ',
            Canvas::stripAnsi($band[0]),
        );

        if (! $colors) {
            $this->assertNoEscape($band);
        }
    }

    #[DataProvider('colorModes')]
    public function test_sticker_has_square_corners_a_title_and_an_offset_hard_shadow(bool $colors): void
    {
        $canvas = new Canvas($colors);
        $sticker = array_map(Canvas::stripAnsi(...), Sticker::text($canvas, 'Bienvenue au musée !', 'Kairo', 32));
        $column = $colors ? '█' : '░';
        $row = $colors ? '▀' : '░';

        $this->assertSame([
            '┌─ Kairo ─────────────────────┐ ',
            '│ Bienvenue au musée !        │'.$column,
            '└─────────────────────────────┘'.$column,
            ' '.str_repeat($row, 31),
        ], $sticker);

        if (! $colors) {
            $this->assertNoEscape(Sticker::text($canvas, 'Bienvenue au musée !', 'Kairo', 32));
        }
    }

    #[DataProvider('colorModes')]
    public function test_sticker_wraps_text_to_its_inner_width(bool $colors): void
    {
        $canvas = new Canvas($colors);
        $paragraph = str_repeat('Une réussite par salle, de 2006 à 2046. ', 6);
        $sticker = Sticker::text($canvas, [$paragraph, '', 'Fin.'], null, 50);

        $this->assertExactWidth($sticker, 50);
        $this->assertSame(45, Sticker::innerWidth(50));
        $this->assertSame('┌'.str_repeat('─', 47).'┐ ', Canvas::stripAnsi($sticker[0]));

        $body = array_slice($sticker, 1, -2);
        $this->assertContains('│ Fin.'.str_repeat(' ', 41).' │', array_map(
            fn (string $line): string => mb_substr(Canvas::stripAnsi($line), 0, 49),
            $body,
        ));

        foreach ($body as $line) {
            $this->assertMatchesRegularExpression('/^│ .{45} │.$/u', Canvas::stripAnsi($line));
        }
    }

    public function test_sticker_keeps_inner_styles_and_restores_its_surface_after_them(): void
    {
        $canvas = new Canvas(true);
        $sticker = Sticker::lines($canvas, ['  '.$canvas->bold('2012').' CRISPR'], 'Plaque', 30);

        $this->assertExactWidth($sticker, 30);
        $this->assertSame('│   2012 CRISPR             │█', Canvas::stripAnsi($sticker[1]));
        $this->assertStringContainsString("\e[1m2012\e[0m", $sticker[1]);

        $surface = explode("\u{E000}", $canvas->style("\u{E000}", 'bg:cream fg:ink'))[0];

        if ($surface !== '') {
            $this->assertStringStartsWith($surface, $sticker[1]);
            $this->assertStringContainsString("\e[1m2012\e[0m".$surface, $sticker[1]);
        }
    }

    #[DataProvider('colorModes')]
    public function test_columns_align_blocks_at_the_top_and_keep_leading_spaces_and_styles(bool $colors): void
    {
        $canvas = new Canvas($colors);
        $left = ['  '.$canvas->style('▄▄▄', 'bold'), ' █ █ █'];
        $right = [$canvas->bold('2012'), 'CRISPR-Cas9', 'objet réel'];

        $lines = Columns::pair($canvas, $left, $right, 10, 2, 30);

        $this->assertExactWidth($lines, 30);
        $this->assertSame([
            '  ▄▄▄'.str_repeat(' ', 7).'2012'.str_repeat(' ', 14),
            ' █ █ █'.str_repeat(' ', 6).'CRISPR-Cas9'.str_repeat(' ', 7),
            str_repeat(' ', 12).'objet réel'.str_repeat(' ', 8),
        ], array_map(Canvas::stripAnsi(...), $lines));

        if ($colors) {
            $this->assertStringContainsString("\e[1m▄▄▄\e[0m", $lines[0]);
            $this->assertStringContainsString("\e[1m2012\e[0m", $lines[0]);
        } else {
            $this->assertNoEscape($lines);
        }
    }

    public function test_columns_put_a_sticker_beside_a_drawing_within_80_columns(): void
    {
        $canvas = new Canvas(true);
        $sticker = Sticker::text($canvas, 'CRISPR-Cas9, les ciseaux génétiques', '2012', 50);
        $lines = Columns::pair($canvas, ['  ▄▄▄▄▄▄', ' █ ◘◘◘◘ █'], $sticker, 26, 4);

        $this->assertCount(count($sticker), $lines);
        $this->assertExactWidth($lines, 80);
        $this->assertSame(Canvas::stripAnsi($sticker[0]), mb_substr(Canvas::stripAnsi($lines[0]), 30));
    }

    #[DataProvider('colorModes')]
    public function test_command_list_never_cuts_a_command_with_the_public_url(bool $colors): void
    {
        config(['app.url' => self::PUBLIC_ROOT]);
        $canvas = new Canvas($colors);

        $commands = [];

        foreach (Commands::available() as $command) {
            $commands[$command['summary']] = Commands::curl($command);
        }

        $commands['Voter ♥'] = 'curl -sL -d "" '.self::PUBLIC_ROOT.'/annee/2046/vote';
        $commands['Salle 2046'] = Commands::curl(['method' => 'GET', 'path' => '/annee/2046']);

        $lines = array_map(Canvas::stripAnsi(...), CommandList::render($canvas, $commands));

        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(80, Canvas::width($line), "Ligne trop large : « {$line} »");
            $this->assertStringEndsNotWith('…', $line);
        }

        foreach ($commands as $command) {
            $this->assertCount(1, array_filter($lines, fn (string $line): bool => str_ends_with($line, $command)), $command);
        }

        $this->assertCount(1, preg_grep('~^  Salle 2046 +curl -sL '.preg_quote(self::PUBLIC_ROOT, '~').'/annee/2046$~u', $lines) ?: []);
        $this->assertContains('    curl -sL -d "" '.self::PUBLIC_ROOT.'/annee/2046/vote', $lines);

        if (! $colors) {
            $this->assertNoEscape(CommandList::render($canvas, $commands));
        }
    }

    public function test_command_list_dims_what_repeats_and_bolds_the_path(): void
    {
        $canvas = new Canvas(true);
        $root = self::PUBLIC_ROOT;

        $this->assertSame(
            "\e[2mcurl -sL {$root}\e[0m\e[1m/plan\e[0m",
            CommandList::command($canvas, "curl -sL {$root}/plan"),
        );
        $this->assertSame(
            "\e[2mcurl -sL \e[0m-d \"\" \e[2m{$root}\e[0m\e[1m/annee/2012/vote\e[0m",
            CommandList::command($canvas, "curl -sL -d \"\" {$root}/annee/2012/vote"),
        );
        $this->assertSame("\e[2mcurl -sL {$root}\e[0m", CommandList::command($canvas, "curl -sL {$root}"));
        $this->assertSame('wget -qO- x', CommandList::command($canvas, 'wget -qO- x'));
    }

    public function test_a_demo_screen_assembles_every_component_within_80_columns(): void
    {
        config(['app.url' => self::PUBLIC_ROOT]);

        foreach ([true, false] as $colors) {
            $canvas = new Canvas($colors);
            $era = $this->eras()[1];

            $screen = $canvas->render([
                Band::era($canvas, $era, '2012 · objet réel'),
                '',
                Columns::pair(
                    $canvas,
                    ['   ▄▄▄▄▄▄', '  █ ◘◘◘◘ █', '  ▀▀▀▀▀▀▀▀'],
                    Sticker::text($canvas, ['2012 · CRISPR-Cas9', 'Couper-coller l\'ADN avec une précision inédite.'], 'Plaque', 50),
                    26,
                    4,
                ),
                '',
                CommandList::render($canvas, [
                    'Salle 2013' => Commands::curl(['method' => 'GET', 'path' => '/annee/2013']),
                    'Le plan' => Commands::curl(['method' => 'GET', 'path' => '/plan']),
                ]),
            ]);

            foreach (explode("\n", $screen) as $line) {
                $this->assertLessThanOrEqual(80, Canvas::width($line));
                $this->assertStringEndsNotWith('…', Canvas::stripAnsi($line));
            }

            $this->assertStringNotContainsString('<', $screen);
            $this->assertSame($colors, str_contains($screen, "\e["));
        }
    }

    /**
     * @return array<int, Era>
     */
    private function eras(): array
    {
        return app(ExhibitRepository::class)->eras();
    }

    /**
     * @param  list<string>  $lines
     */
    private function assertExactWidth(array $lines, int $width): void
    {
        foreach ($lines as $number => $line) {
            $this->assertSame($width, Canvas::width($line), sprintf(
                'La ligne %d fait %d colonnes au lieu de %d : « %s »',
                $number + 1,
                Canvas::width($line),
                $width,
                Canvas::stripAnsi($line),
            ));
        }
    }

    /**
     * @param  list<string>  $lines
     */
    private function assertNoEscape(array $lines): void
    {
        $this->assertStringNotContainsString("\e", implode("\n", $lines));
    }
}
