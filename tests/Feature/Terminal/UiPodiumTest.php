<?php

namespace Tests\Feature\Terminal;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Ui\Podium;
use Tests\TestCase;

/**
 * Les 4 podiums d'époque en caractères (TRM-14) : dessin de la fiche centré, podium de l'époque.
 */
class UiPodiumTest extends TestCase
{
    public function test_every_exhibit_sits_on_a_podium_of_exact_width(): void
    {
        $exhibits = app(ExhibitRepository::class);
        $plain = new Canvas(colors: false);
        $colored = new Canvas(colors: true);

        $this->assertCount(41, $exhibits->all());
        Canvas::forgetUnknownGlyphs();

        foreach ($exhibits->all() as $exhibit) {
            $era = $exhibits->eraFor($exhibit->year)->id;
            $lines = Podium::render($plain, $era, $exhibit->ascii);
            $colorLines = Podium::render($colored, $era, $exhibit->ascii);

            $this->assertCount(count($exhibit->ascii) + Podium::HEIGHT, $lines, "Hauteur de {$exhibit->year}");
            $this->assertSame($lines, array_map(Canvas::stripAnsi(...), $colorLines), "Les couleurs changent la forme de {$exhibit->year}");

            foreach ([...$lines, ...$colorLines] as $line) {
                $this->assertSame(Podium::WIDTH, Canvas::width($line), "Largeur d'une ligne de {$exhibit->year} : « {$line} »");
                $this->assertStringNotContainsString('<', $line, "« < » dans le podium de {$exhibit->year}");
            }

            foreach ($lines as $line) {
                $this->assertStringNotContainsString("\e", $line, "ESC sans couleurs dans {$exhibit->year}");
                $this->assertDoesNotMatchRegularExpression('/[^'.Canvas::SAFE_CHARACTERS.']/u', $line, "Glyphe hors WGL4 dans {$exhibit->year}");
            }
        }

        $this->assertSame([], Canvas::unknownGlyphs(), 'Glyphes inconnus dans un dessin');
    }

    public function test_the_drawing_keeps_its_leading_spaces(): void
    {
        $exhibits = app(ExhibitRepository::class);
        $canvas = new Canvas(colors: false);

        foreach ($exhibits->all() as $exhibit) {
            $lines = Podium::render($canvas, $exhibits->eraFor($exhibit->year)->id, $exhibit->ascii);
            $shifts = [];

            foreach ($exhibit->ascii as $index => $artLine) {
                $expected = rtrim(Canvas::sanitize(str_replace('<', '‹', $artLine)));

                if ($expected === '') {
                    continue;
                }

                $shift = strspn($lines[$index], ' ') - strspn($expected, ' ');
                $shifts[] = $shift;

                $this->assertGreaterThanOrEqual(0, $shift);
                $this->assertSame($expected, rtrim(substr($lines[$index], $shift)), "Ligne {$index} du dessin {$exhibit->year}");
            }

            $this->assertCount(1, array_unique($shifts), "Le dessin {$exhibit->year} est décalé ligne par ligne");
        }
    }

    public function test_angle_brackets_of_drawings_are_replaced(): void
    {
        $lines = Podium::render(new Canvas(colors: false), 1, ['  <1,5°C', '<__  <']);

        $this->assertStringContainsString('‹1,5°C', $lines[0]);
        $this->assertStringContainsString('‹__  ‹', $lines[1]);
    }

    public function test_each_era_podium_is_recognisable_without_colors(): void
    {
        $canvas = new Canvas(colors: false);
        $podiums = [];

        foreach ([1, 2, 3, 4] as $era) {
            $podiums[$era] = array_slice(Podium::render($canvas, $era, ['objet']), 1);
            $this->assertCount(Podium::HEIGHT, $podiums[$era]);
        }

        $table = implode("\n", $podiums[1]);
        $this->assertStringContainsString('▓', $table, 'Pied tonneau cerclé');
        $this->assertStringContainsString('██', $podiums[1][1], 'Plateau de la table');

        $hexagon = implode("\n", $podiums[2]);
        $this->assertMatchesRegularExpression('/◄█+►/u', $hexagon, 'Dessus hexagonal en pointe');
        $this->assertMatchesRegularExpression('/▓▓▓█+▓▓▓/u', $hexagon, 'Faces latérales du socle');

        $pot = implode("\n", $podiums[3]);
        $this->assertGreaterThanOrEqual(6, substr_count($pot, '♣'), 'Petites plantes autour du pot');

        $this->assertSame('', trim($podiums[4][4]), 'La coupe flotte : un vide la sépare de son ombre');
        $this->assertMatchesRegularExpression('/░{10,}/u', $podiums[4][5], 'Ombre au sol');
        $this->assertStringContainsString('♣', implode("\n", $podiums[4]), 'Un peu de lierre');

        $this->assertCount(4, array_unique(array_map(static fn (array $lines): string => implode("\n", $lines), $podiums)));
    }

    public function test_colors_are_sgr_only_and_leave_the_drawing_alone(): void
    {
        $canvas = new Canvas(colors: true);

        foreach ([1, 2, 3, 4] as $era) {
            $lines = Podium::render($canvas, $era, ['objet']);

            $this->assertStringNotContainsString("\e", $lines[0], 'Le dessin garde la couleur par défaut du terminal');

            foreach ($lines as $line) {
                $this->assertDoesNotMatchRegularExpression('/\e(?!\[[0-9;:]*m)/', $line, 'Seulement des séquences SGR');
            }

            if (class_exists('App\Terminal\Theme')) {
                $this->assertStringContainsString("\e[", implode('', array_slice($lines, 1)), "Podium {$era} sans couleur d'époque");
            }
        }
    }

    public function test_an_exhibit_without_drawing_gets_a_small_showcase_with_its_year(): void
    {
        $lines = Podium::render(new Canvas(colors: false), 4, [], year: 2031);

        $this->assertCount(4 + Podium::HEIGHT, $lines);
        $this->assertStringContainsString('│  2031  │', $lines[2]);
        $this->assertStringContainsString('┌────────┐', $lines[0]);
    }

    public function test_other_widths_keep_lines_aligned(): void
    {
        $canvas = new Canvas(colors: false);

        foreach ([24, 33, 40] as $width) {
            foreach ([1, 2, 3, 4] as $era) {
                foreach (Podium::render($canvas, $era, ['  __', ' (__)'], $width) as $line) {
                    $this->assertSame($width, Canvas::width($line), "Époque {$era} en {$width} colonnes : « {$line} »");
                }
            }
        }
    }
}
