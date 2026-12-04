<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use App\Terminal\Theme;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_every_era_has_all_its_roles_and_the_shared_tokens_exist(): void
    {
        foreach ([1, 2, 3, 4] as $era) {
            foreach (Theme::ERA_ROLES as $role) {
                $this->assertTrue(Theme::has(Theme::eraToken($era, $role)), Theme::eraToken($era, $role));
            }
        }

        foreach (['ink', 'cream', 'love', 'alert'] as $token) {
            $this->assertTrue(Theme::has($token), $token);
        }

        $this->assertSame('era2-on', Theme::eraToken(2, 'on'));
        $this->assertSame('era4', Theme::eraToken(9));
        $this->assertCount(4 + 4 * count(Theme::ERA_ROLES), Theme::tokens());
    }

    public function test_theme_colors_come_from_eras_css(): void
    {
        $css = strtolower(File::get(resource_path('css/eras.css')));

        foreach (Theme::tokens() as $token) {
            $hex = Theme::hex($token);

            if ($token === 'alert') {
                $this->assertNull($hex, 'alert est le rouge du terminal, hors eras.css');

                continue;
            }

            $this->assertNotNull($hex, $token);
            $this->assertStringContainsString(strtolower($hex), $css, "{$token} ({$hex}) n'est pas dans eras.css");
        }
    }

    public function test_xterm_indices_and_ansi_fallbacks_are_in_range(): void
    {
        foreach (Theme::tokens() as $token) {
            $xterm = Theme::xterm($token);

            if ($xterm !== null) {
                $this->assertGreaterThanOrEqual(16, $xterm, "{$token} : les indices 0–15 dépendent du thème du terminal");
                $this->assertLessThanOrEqual(255, $xterm, $token);
            }

            $this->assertGreaterThanOrEqual(0, Theme::ansi16($token), $token);
            $this->assertLessThanOrEqual(15, Theme::ansi16($token), $token);
        }

        $this->assertSame(5, Theme::ansi16('era1'));
        $this->assertSame(6, Theme::ansi16('era2'));
        $this->assertSame(3, Theme::ansi16('era3'));
        $this->assertSame(2, Theme::ansi16('era4'));
        $this->assertSame(13, Theme::ansi16('love'));
        $this->assertSame(1, Theme::ansi16('alert'));
    }

    public function test_unknown_token_is_rejected_by_theme_and_ignored_by_canvas(): void
    {
        $this->assertFalse(Theme::has('era5'));
        $this->assertSame('texte', (new Canvas)->style('texte', 'fg:era5 bg:nope'));

        $this->expectException(InvalidArgumentException::class);
        Theme::sgr('era5');
    }

    public function test_style_uses_256_colors_by_default_16_on_request_and_nothing_without_colors(): void
    {
        $this->assertSame("\e[1;38;5;231;48;5;132mx\e[0m", (new Canvas)->style('x', 'bold fg:era1-on bg:era1'));
        $this->assertSame("\e[1;97;45mx\e[0m", (new Canvas(true, 16))->style('x', 'bold fg:era1-on bg:era1'));
        $this->assertSame("\e[95mx\e[0m", (new Canvas(true, 16))->style('x', 'fg:love'));
        $this->assertSame('x', (new Canvas(false))->style('x', 'bold fg:era1-on bg:era1'));

        $this->assertSame("\e[31;41mx\e[0m", (new Canvas)->style('x', 'fg:alert bg:alert'), 'alert reste le rouge du terminal');
        $this->assertSame("\e[2;31mx\e[0m", (new Canvas)->style('x', 'dim red'), 'les anciens noms de style restent valables');
    }

    public function test_palette_follows_the_couleurs_query_parameter(): void
    {
        $this->assertSame(256, Canvas::forRequest(request()->duplicate(['format' => 'txt']))->palette);
        $this->assertSame(16, Canvas::forRequest(request()->duplicate(['couleurs' => '16']))->palette);
        $this->assertFalse(Canvas::forRequest(request()->duplicate(['nocolor' => '']))->colors);
    }

    public function test_sanitize_replaces_known_glyphs_with_safe_ones_of_the_same_width(): void
    {
        $this->assertSame('┌─┐└─┘ / \\ X ► ◄ ► ◄ ♦ ◊ ● ○ ○ ●', Canvas::sanitize('╭─╮╰─╯ ╱ ╲ ╳ ▸ ◂ ▶ ◀ ◆ ◇ ◉ ◎ ◯ ◕'));
        $this->assertSame('^ _ ^ : * * * * * *', Canvas::sanitize('^ ‿ ^ ∴ ★ ☆ ✦ ✿ ⚛ ☄'));
        $this->assertSame('# ○ + = ☼ ♥ re CO2', Canvas::sanitize('⌨ ⏱ ✚ ⚖ ☀ ❤ ʳᵉ CO₂'));
        $this->assertSame('(^^)', Canvas::sanitize('(︵)'));

        foreach (['☰', '⚡', '⛪', '︵', '╭', '◆', '‿'] as $glyph) {
            $this->assertSame(Canvas::width($glyph), Canvas::width(Canvas::sanitize($glyph)), "largeur de {$glyph}");
        }

        $this->assertSame([], Canvas::unknownGlyphs());
    }

    public function test_sanitize_removes_emoji_with_their_space_and_keeps_wgl4_symbols(): void
    {
        $this->assertSame('2012 · CRISPR', Canvas::sanitize('2012 · 🧬 CRISPR'));
        $this->assertSame('Trou noir', Canvas::sanitize('🕳️ Trou noir'));
        $this->assertSame('astronaute fr', Canvas::sanitize('🧑‍🚀 astronaute 🇫🇷 fr'));
        $this->assertSame('♥ 12 votes ♥', Canvas::sanitize('♥️ 12 votes ❤️'));
        $this->assertSame('café « œuvre » — ≡ ⌂ ♪ ☺ ← → … € ©', Canvas::sanitize('café « œuvre » — ≡ ⌂ ♪ ☺ ← → … € ©'));
        $this->assertSame([], Canvas::unknownGlyphs());
    }

    public function test_sanitize_marks_unknown_glyphs_and_keeps_their_width(): void
    {
        $this->assertSame('[oo] ????', Canvas::sanitize('[oo] 你好'));
        $this->assertSame(['你', '好'], Canvas::unknownGlyphs());

        Canvas::forgetUnknownGlyphs();
        $this->assertSame([], Canvas::unknownGlyphs());
    }

    public function test_sanitize_keeps_only_sgr_sequences_and_printable_characters(): void
    {
        $this->assertSame(
            "ab\e[1;38;5;132mc\e[0m d",
            Canvas::sanitize("\e[2J\e[Ha\e[?25lb\e[1;38;5;132mc\e[0m\e]0;titre\x07\td\r"),
        );
        $this->assertSame("ligne 1\nligne 2", Canvas::sanitize("ligne 1\nligne 2\x07"));
    }

    public function test_render_applies_the_safety_net_and_boxes_use_square_corners(): void
    {
        $canvas = new Canvas(false);
        $output = $canvas->render([$canvas->box('Bonjour', 'Salle'), '▸ 2026 ◆ 🧬 Le Prompt']);

        $this->assertStringContainsString('┌─ Salle ', $output);
        $this->assertStringContainsString('└──', $output);
        $this->assertStringContainsString('► 2026 ♦ Le Prompt', $output);
        $this->assertDoesNotMatchRegularExpression('/[╭╮╰╯▸◆]/u', $output);
    }

    public function test_every_current_screen_passes_the_strengthened_checks_in_both_palettes(): void
    {
        foreach (['/', '/aide', '/plan', '/annee/2006', '/annee/2026', '/annee/2046', '/mascotte?annee=2046', '/annee/1999'] as $uri) {
            $separator = str_contains($uri, '?') ? '&' : '?';

            $this->assertTerminalScreen($this->getTerminal($uri));
            $this->assertTerminalScreen($this->getTerminal($uri.$separator.'couleurs=16'));
            $this->assertTerminalScreen($this->getTerminal($uri.$separator.'nocolor'));
        }
    }
}
