<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Les dessins ASCII des vitrines gardent leurs espaces (TRM-09).
 */
class VitrineAsciiTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_box_lines_keeps_spaces_and_indentation(): void
    {
        $box = (new Canvas(colors: false))->boxLines(['  |   |', '   \_/'], 'Vitrine', 20);

        $this->assertSame('│ '.str_pad('  |   |', 16).' │', $box[1]);
        $this->assertSame('│ '.str_pad('   \_/', 16).' │', $box[2]);
        $this->assertSame(20, Canvas::width($box[1]));
    }

    public function test_box_lines_crops_lines_that_are_too_wide(): void
    {
        $box = (new Canvas(colors: false))->boxLines([str_repeat('#', 30)], null, 12);

        $this->assertSame(12, Canvas::width($box[1]));
    }

    public function test_year_room_vitrine_keeps_the_drawing(): void
    {
        $lines = explode("\n", (string) $this->assertTerminalScreen($this->getTerminal('/annee/2012?nocolor'))->getContent());
        $scissors = preg_grep('/^ +\\\\  \/  ciseaux/u', $lines);
        $bases = preg_grep('/^ +A─T  G─C/u', $lines);

        $this->assertCount(1, $scissors, 'Le dessin 2012 (ciseaux) est sur le podium');
        $this->assertCount(1, $bases, 'Le dessin 2012 (bases A─T) est sur le podium');
        $this->assertSame(1, strspn((string) reset($scissors), ' ') - strspn((string) reset($bases), ' '), 'Espaces de tête du dessin conservés');
    }
}
