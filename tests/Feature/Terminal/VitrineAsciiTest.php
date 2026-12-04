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
        $content = (string) $this->getTerminal('/annee/2012?nocolor')->getContent();

        $this->assertMatchesRegularExpression('/│ +\\\\  \/  ciseaux +│/u', $content);
        $this->assertMatchesRegularExpression('/│ +A─T  G─C +│/u', $content);
    }
}
