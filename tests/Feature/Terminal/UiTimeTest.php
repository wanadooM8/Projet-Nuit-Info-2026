<?php

namespace Tests\Feature\Terminal;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Ui\BigDigits;
use App\Terminal\Ui\Timeline;
use Tests\TestCase;

/**
 * Grands chiffres et frise 2006 → 2046 (TRM-12).
 */
class UiTimeTest extends TestCase
{
    public function test_each_digit_is_three_lines_of_three_columns(): void
    {
        $canvas = new Canvas(colors: false);

        foreach (str_split('0123456789') as $digit) {
            $lines = BigDigits::render($canvas, $digit);

            $this->assertCount(BigDigits::HEIGHT, $lines, "chiffre {$digit}");

            foreach ($lines as $line) {
                $this->assertSame(3, Canvas::width($line), "chiffre {$digit}");
            }
        }
    }

    public function test_the_ten_digits_are_all_different(): void
    {
        $canvas = new Canvas(colors: false);
        $drawings = array_map(
            static fn (string $digit): string => implode("\n", BigDigits::render($canvas, $digit)),
            str_split('0123456789'),
        );

        $this->assertCount(10, array_unique($drawings));
    }

    public function test_big_digits_have_exact_widths(): void
    {
        $canvas = new Canvas(colors: false);

        $this->assertSame(['▀▀█ █▀█ ▄█  ▀▀█', '█▀▀ █ █  █  █▀▀', '▀▀▀ ▀▀▀ ▀▀▀ ▀▀▀'], BigDigits::render($canvas, '2012'));

        foreach (['2012' => 15, '404' => 11, '2006 → 2046' => 41, '20·12' => 17, '' => 0] as $text => $width) {
            $this->assertSame($width, BigDigits::width((string) $text), "« {$text} »");

            foreach (BigDigits::render($canvas, (string) $text) as $line) {
                $this->assertSame($width, Canvas::width($line), "« {$text} »");
            }
        }
    }

    public function test_big_digits_padding_widens_every_line(): void
    {
        foreach (BigDigits::render(new Canvas(colors: false), '2012', '', 2) as $line) {
            $this->assertSame(19, Canvas::width($line));
            $this->assertStringStartsWith('  ', $line);
        }
    }

    public function test_big_digits_are_styled_only_with_colors(): void
    {
        $colored = BigDigits::render(new Canvas(colors: true), '2012', 'bold');
        $plain = BigDigits::render(new Canvas(colors: false), '2012', 'bold fg:era1-on bg:era1', 1);

        $this->assertStringStartsWith("\e[1m", $colored[0]);
        $this->assertStringNotContainsString("\e", implode('', $plain));
    }

    public function test_timeline_fits_in_80_columns(): void
    {
        foreach ([true, false] as $colors) {
            $canvas = new Canvas(colors: $colors);

            foreach ([2006, 2026, 2046] as $year) {
                $lines = Timeline::render($canvas, $year);

                $this->assertCount(2, $lines);

                foreach ($lines as $line) {
                    $this->assertLessThanOrEqual(Canvas::WIDTH, Canvas::width($line), "frise {$year}");
                }
            }
        }
    }

    public function test_timeline_has_one_cell_per_year_with_the_marker_on_the_current_year(): void
    {
        $canvas = new Canvas(colors: false);

        foreach ([2006, 2012, 2026, 2033, 2046] as $year) {
            [$band] = Timeline::render($canvas, $year);
            $cells = mb_substr($band, 5, 41);

            $this->assertStringStartsWith('2006 ', $band);
            $this->assertSame(' 2046', mb_substr($band, 46, 5));
            $this->assertSame('●', mb_substr($cells, $year - 2006, 1), "frise {$year}");
            $this->assertSame(1, mb_substr_count($cells, '●'), "frise {$year}");
            $this->assertStringContainsString("vous êtes en {$year}", $band);
        }
    }

    public function test_timeline_marks_the_arrival_in_2026(): void
    {
        $canvas = new Canvas(colors: false);

        [$band, $eras] = Timeline::render($canvas, 2012);

        $this->assertSame('♦', mb_substr($band, 5 + 20, 1));
        $this->assertStringContainsString('♦ arrivée en 2026', $eras);

        [$arrivalBand] = Timeline::render($canvas, 2026);

        $this->assertStringNotContainsString('♦', $arrivalBand);
    }

    public function test_timeline_shows_the_current_era_with_double_lines(): void
    {
        $canvas = new Canvas(colors: false);

        $this->assertStringContainsString('╚══ 1 ═══╝└── 2 ───┘└── 3 ───┘└─── 4 ───┘', Timeline::render($canvas, 2012)[1]);
        $this->assertStringContainsString('└── 1 ───┘╚══ 2 ═══╝└── 3 ───┘└─── 4 ───┘', Timeline::render($canvas, 2016)[1]);
        $this->assertStringContainsString('└── 1 ───┘└── 2 ───┘└── 3 ───┘╚═══ 4 ═══╝', Timeline::render($canvas, 2046)[1]);
    }

    public function test_timeline_eras_follow_the_museum_content(): void
    {
        $repository = $this->app->make(ExhibitRepository::class);

        foreach (range(ExhibitRepository::MIN_YEAR, ExhibitRepository::MAX_YEAR) as $year) {
            $this->assertSame($repository->eraFor($year)->id, Timeline::eraOf($year), "année {$year}");
        }

        $this->assertNull(Timeline::eraOf(2005));
        $this->assertNull(Timeline::eraOf(2047));
    }

    public function test_timeline_without_colors_has_no_escape_sequence(): void
    {
        $lines = Timeline::render(new Canvas(colors: false), 2012);

        $this->assertStringNotContainsString("\e", implode("\n", $lines));
    }

    public function test_timeline_shrinks_with_the_available_width(): void
    {
        $canvas = new Canvas(colors: false);

        foreach ([72 => 72, 71 => 51, 51 => 51, 50 => 41, 30 => 30] as $width => $expected) {
            foreach (Timeline::render($canvas, 2012, $width) as $line) {
                $this->assertSame($expected, Canvas::width($line), "largeur {$width}");
            }
        }

        foreach (Timeline::render($canvas, 2012, legend: false) as $line) {
            $this->assertSame(51, Canvas::width($line));
        }
    }
}
