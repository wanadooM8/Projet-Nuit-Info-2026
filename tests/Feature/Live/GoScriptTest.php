<?php

namespace Tests\Feature\Live;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Le script de la visite interactive : `curl -sL …/go | sh` (TRM-23).
 */
class GoScriptTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_the_script_is_served_as_text_with_the_museum_address(): void
    {
        $response = $this->getTerminal('/go');
        $script = (string) $response->getContent();

        $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8');

        $this->assertStringStartsWith("#!/bin/sh\n", $script);
        $this->assertStringContainsString("BASE='".rtrim((string) config('app.url'), '/')."'", $script);
        $this->assertStringContainsString('CALME=${MUSEE_CALME:-0}', $script);
        $this->assertStringNotContainsString('__MUSEE_', $script);
    }

    public function test_calme_turns_animations_off_by_default(): void
    {
        $this->assertStringContainsString(
            'CALME=${MUSEE_CALME:-1}',
            (string) $this->getTerminal('/go?calme')->getContent(),
        );
    }

    public function test_browsers_can_read_the_script_before_running_it(): void
    {
        $this->get('/go', ['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/133.0'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee('/dev/tty', false);
    }

    public function test_the_script_stays_short_commented_and_restores_the_terminal(): void
    {
        $script = (string) $this->getTerminal('/go')->getContent();

        $this->assertLessThanOrEqual(150, substr_count($script, "\n"), 'Un script long fait peur au jury.');
        $this->assertStringContainsString('trap cleanup EXIT', $script);
        $this->assertStringContainsString('stty "$SAVED"', $script);
        $this->assertStringContainsString("printf '\\033[0m\\033[?25h'", $script);
        $this->assertStringContainsString('X-Musee-Keys', $script);
    }

    public function test_the_script_is_valid_posix_shell(): void
    {
        $shells = array_filter(
            ['sh', 'dash', 'bash', 'zsh'],
            static fn (string $shell): bool => (new ExecutableFinder)->find($shell) !== null,
        );

        if ($shells === []) {
            $this->markTestSkipped('Aucun shell disponible pour vérifier la syntaxe.');
        }

        $path = tempnam(sys_get_temp_dir(), 'go-sh-');
        file_put_contents($path, (string) $this->getTerminal('/go')->getContent());

        try {
            foreach ($shells as $shell) {
                $process = new Process([$shell, '-n', $path]);
                $process->run();

                $this->assertTrue($process->isSuccessful(), "{$shell} -n : ".$process->getErrorOutput());
            }
        } finally {
            unlink($path);
        }
    }
}
