<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use App\Terminal\Ui\Kairo;
use Tests\TestCase;

/**
 * Kairo en pixel art, sa bulle, ses libellés et ses répliques (TRM-13).
 */
class KairoSpriteTest extends TestCase
{
    /**
     * Hauteur et largeur de chaque taille de sprite.
     *
     * @var array<string, array{0: int, 1: int}>
     */
    private const SIZES = ['grand' => [9, 11], 'petit' => [5, 7]];

    private const FACES = ['^_^', '^_~', '¬_¬', 'ò_ó', 'Ò_Ó', '×_×'];

    public function test_every_mood_and_size_keeps_constant_line_widths(): void
    {
        foreach ([new Canvas(colors: true), new Canvas(colors: false)] as $canvas) {
            foreach (self::SIZES as $size => [$height, $width]) {
                foreach (range(0, Kairo::MAX_MALICE) as $malice) {
                    $sprite = Kairo::sprite($canvas, $malice, $size);
                    $context = "{$size}, malice {$malice}, ".($canvas->colors ? 'couleurs' : 'sans couleurs');

                    $this->assertCount($height, $sprite, $context);

                    foreach ($sprite as $line) {
                        $this->assertSame($width, Canvas::width($line), $context);
                        $this->assertStringNotContainsString('<', $line, $context);
                    }
                }
            }
        }
    }

    public function test_the_screen_shows_the_face_of_each_mood(): void
    {
        $canvas = new Canvas(colors: false);

        foreach (self::FACES as $malice => $face) {
            foreach (array_keys(self::SIZES) as $size) {
                $sprite = Kairo::sprite($canvas, $malice, $size);

                $this->assertStringContainsString($face, $sprite[intdiv(count($sprite), 2)], "{$size}, malice {$malice}");
            }
        }
    }

    public function test_the_plain_sprite_is_the_hourglass_silhouette_without_escape_sequences(): void
    {
        $canvas = new Canvas(colors: false);

        $this->assertSame([
            '███████████',
            ' █▒▓▓▓▓▓▒█ ',
            '  █░▒▓▒░█  ',
            '  ▄▄█▓█▄▄  ',
            '  █ ^_^ █  ',
            '  ▀▀█▓█▀▀  ',
            '  █░▒▓▒░█  ',
            ' █▒▓▓▓▓▓▒█ ',
            '███████████',
        ], Kairo::sprite($canvas, 0));

        $this->assertSame([
            '███████',
            ' ▀▓▓▓▀ ',
            ' █×_×█ ',
            ' ▄▓▓▓▄ ',
            '███████',
        ], Kairo::sprite($canvas, 5, 'petit'));

        foreach (range(0, Kairo::MAX_MALICE) as $malice) {
            $drawing = implode('', Kairo::sprite($canvas, $malice));

            $this->assertStringNotContainsString("\e", $drawing);
            $this->assertMatchesRegularExpression('/^[ ▀▄█░▒▓^_~¬òóÒÓ×]+$/u', $drawing);
        }
    }

    public function test_the_screen_cracks_when_kairo_turns_menacing(): void
    {
        $canvas = new Canvas(colors: false);

        $this->assertSame('  █ ò_ó █  ', Kairo::sprite($canvas, 3)[4]);
        $this->assertSame('  █ Ò_Ó▒█  ', Kairo::sprite($canvas, 4)[4]);
        $this->assertSame('  █▒×_×▒█  ', Kairo::sprite($canvas, 5)[4]);
    }

    public function test_the_colored_sprite_only_uses_sgr_sequences_and_the_same_silhouette(): void
    {
        $colored = Kairo::sprite(new Canvas(colors: true), 3);
        $plain = Kairo::sprite(new Canvas(colors: false), 3);

        foreach ($colored as $row => $line) {
            $this->assertSame(0, preg_match('/\e(?!\[[0-9;]*m)/', $line), "ligne {$row} : seulement des séquences SGR");
            $this->assertSame(Canvas::width($plain[$row]), Canvas::width($line));
        }
    }

    public function test_out_of_range_malice_and_unknown_size_fall_back_safely(): void
    {
        $canvas = new Canvas(colors: false);

        $this->assertSame(Kairo::sprite($canvas, 0), Kairo::sprite($canvas, -3));
        $this->assertSame(Kairo::sprite($canvas, 5), Kairo::sprite($canvas, 12));
        $this->assertSame(Kairo::sprite($canvas, 2, 'grand'), Kairo::sprite($canvas, 2, 'géant'));
    }

    public function test_labels_keep_the_pinned_wording(): void
    {
        $this->assertSame([
            'Kairo · serviable',
            'Kairo · taquine',
            'Kairo · malicieuse',
            'Kairo · sournoise',
            'Kairo · menaçante',
            'Kairo · PRISE DE CONTRÔLE',
        ], array_map(Kairo::label(...), range(0, Kairo::MAX_MALICE)));

        $this->assertSame('Kairo · serviable', Kairo::label(-1));
        $this->assertSame('Kairo · PRISE DE CONTRÔLE', Kairo::label(9));
    }

    public function test_says_puts_a_titled_bubble_pointing_at_kairo_within_80_columns(): void
    {
        $text = str_repeat('Une salle par année, une réussite humaine dans chacune. ', 5);

        foreach ([new Canvas(colors: true), new Canvas(colors: false)] as $canvas) {
            foreach (array_keys(self::SIZES) as $size) {
                foreach (range(0, Kairo::MAX_MALICE) as $malice) {
                    $lines = Kairo::says($canvas, $text, $malice, size: $size);
                    $plain = Canvas::stripAnsi(implode("\n", $lines));
                    $context = "{$size}, malice {$malice}, ".($canvas->colors ? 'couleurs' : 'sans couleurs');

                    foreach ($lines as $line) {
                        $this->assertLessThanOrEqual(Canvas::WIDTH, Canvas::width($line), $context);
                    }

                    $this->assertStringContainsString('┌─ '.Kairo::label($malice).' ─', $plain, $context);
                    $this->assertSame(1, mb_substr_count($plain, '◄'), $context);
                    $this->assertStringContainsString('réussite humaine', $plain, $context);
                    $this->assertStringContainsString(self::FACES[$malice], $plain, $context);
                    $this->assertStringNotContainsString('<', $plain, $context);
                }
            }
        }
    }

    public function test_the_pointer_faces_kairo_screen_and_the_bubble_hugs_short_text(): void
    {
        $lines = Kairo::says(new Canvas(colors: false), 'Bienvenue. Tout est normal ici.', 2);

        $this->assertSame([
            '███████',
            ' ▀▓▓▓▀   ┌─ Kairo · malicieuse ────────────┐',
            ' █¬_¬█  ◄│ Bienvenue. Tout est normal ici. │',
            ' ▄▓▓▓▄   └─────────────────────────────────┘',
            '███████',
        ], array_map(rtrim(...), $lines));
    }

    public function test_says_respects_a_narrow_width_with_the_big_sprite(): void
    {
        $lines = Kairo::says(new Canvas(colors: false), 'Terminal détourné par Kairo. /aide fonctionne encore.', 5, 40, 'grand');

        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(40, Canvas::width($line));
        }

        $this->assertGreaterThanOrEqual(9, count($lines));
        $this->assertStringContainsString('◄', implode("\n", $lines));
    }

    public function test_line_reads_a_reply_from_the_script_and_fills_variables(): void
    {
        $script = json_decode((string) file_get_contents(resource_path('content/mascot/lines.json')), true);

        $greeting = Kairo::line('terminal.greeting', 3);
        $this->assertContains($greeting, $script['terminal']['greeting']['3']);

        $vote = Kairo::line('success.vote', 4);
        $this->assertContains($vote, $script['contexts']['success.vote']['4']);

        $room = (string) Kairo::line('room-entered', 0, ['year' => 2012, 'title' => 'CRISPR']);
        $expected = array_map(
            static fn (string $line): string => strtr($line, ['{year}' => '2012', '{title}' => 'CRISPR']),
            $script['contexts']['room-entered']['0'],
        );
        $this->assertContains($room, $expected);
        $this->assertStringNotContainsString('{', $room);
    }

    public function test_line_is_null_for_a_missing_context_and_never_lets_markup_through(): void
    {
        $this->assertNull(Kairo::line('inexistant', 0));
        $this->assertNull(Kairo::line('terminal.inexistant', 0));

        $line = (string) Kairo::line('room-entered', 0, ['year' => 2012, 'title' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<', $line);
        $this->assertStringContainsString('«script»', $line);
    }
}
