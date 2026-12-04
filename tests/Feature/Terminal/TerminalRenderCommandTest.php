<?php

namespace Tests\Feature\Terminal;

use App\Console\Commands\TerminalRenderCommand;
use App\Models\ExhibitVote;
use App\Terminal\Canvas;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * `php artisan terminal:render` : l'écran tel que curl le reçoit, et la copie du jury en HTML (TRM-15).
 */
class TerminalRenderCommandTest extends TestCase
{
    public function test_renders_the_map_like_curl(): void
    {
        $this->assertSame(0, Artisan::call('terminal:render', ['chemin' => '/plan']));

        $output = Artisan::output();

        $this->assertStringContainsString('PLAN', $output);
        $this->assertStringContainsString('2046', $output);
        $this->assertStringNotContainsString('<', $output);

        foreach (explode("\n", $output) as $line) {
            $this->assertLessThanOrEqual(Canvas::WIDTH, Canvas::width($line));
        }
    }

    public function test_nocolor_output_has_no_escape_sequence(): void
    {
        Artisan::call('terminal:render', ['chemin' => '/plan', '--nocolor' => true]);

        $output = Artisan::output();

        $this->assertStringContainsString('PLAN', $output);
        $this->assertStringNotContainsString("\e", $output);
    }

    public function test_html_copy_shows_the_screen_on_dark_and_light_backgrounds(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'copie').'.html';

        try {
            $this->assertSame(0, Artisan::call('terminal:render', ['chemin' => '/annee/2012', '--html' => $file]));

            $html = (string) file_get_contents($file);
        } finally {
            @unlink($file);
        }

        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertStringContainsString('<pre class="dark">', $html);
        $this->assertStringContainsString('<pre class="light">', $html);
        $this->assertStringContainsString('GET /annee/2012 · 200', $html);
        $this->assertStringNotContainsString("\e", $html);
    }

    public function test_html_copy_renders_sgr_and_flags_everything_else(): void
    {
        $html = TerminalRenderCommand::toHtml([[
            'label' => 'essai',
            'content' => "\e[1;38;5;132;48;5;231mA\e[0m \e[2;34mB\e[22;39m <C> \e[2J\e[H\rD",
        ]]);

        $this->assertStringContainsString('<span style="color:#af5f87;background:#ffffff;font-weight:bold">A</span>', $html);
        $this->assertStringContainsString('color-mix(in srgb, #0000ee 55%, transparent)', $html);
        $this->assertStringContainsString(' &lt;C&gt; ', $html);
        $this->assertStringContainsString('<span class="bad" title="séquence non SGR">␛[2J</span>', $html);
        $this->assertStringContainsString('<span class="bad" title="séquence non SGR">␍</span>', $html);
        $this->assertStringNotContainsString("\e", $html);
    }

    public function test_post_votes_like_curl_d(): void
    {
        $this->assertSame(0, Artisan::call('terminal:render', ['chemin' => '/annee/2012/vote', '--post' => true]));

        $this->assertSame(1, ExhibitVote::query()->where('year', 2012)->value('count'));
    }

    public function test_all_renders_every_screen_of_the_curl_tour(): void
    {
        $screens = TerminalRenderCommand::allScreens();

        $this->assertCount(3 + 41 + 6 + 2 + 1, array_unique($screens));

        Artisan::call('terminal:render', ['--tout' => true, '--nocolor' => true]);

        $output = Artisan::output();

        $this->assertSame(count($screens), substr_count($output, "\n── GET "));
        $this->assertStringContainsString('── GET /annee/2050 · 404 ──', $output);

        // Le voyage efface encore l'écran, même avec ?nocolor (ConvertEmptyStringsToNull) : TRM-20 retire l'effacement.
        $this->assertStringNotContainsString("\e", str_replace(["\e[2J", "\e[H"], '', $output));
    }
}
