<?php

namespace Tests\Feature\Terminal;

use App\Museum\ExhibitRepository;
use Illuminate\Support\Facades\File;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

class MuseumYearScreenTest extends TestCase
{
    use InteractsWithTerminal;

    private string $tempContentDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempContentDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'museum_term_year_'.uniqid();
        File::makeDirectory($this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-1', 0777, true);
        File::copy(
            resource_path('content/eras.json'),
            $this->tempContentDir.DIRECTORY_SEPARATOR.'eras.json',
        );
        File::copy(
            base_path('tests/Fixtures/exhibits/era-1/2012.json'),
            $this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-1'.DIRECTORY_SEPARATOR.'2012.json',
        );
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempContentDir);

        parent::tearDown();
    }

    public function test_it_renders_a_real_exhibit_in_terminal(): void
    {
        $this->app->singleton(ExhibitRepository::class, fn (): ExhibitRepository => new ExhibitRepository($this->tempContentDir));

        $response = $this->getTerminal('/annee/2012');

        $this->assertTerminalScreen($response)
            ->assertOk()
            ->assertSee('ÉPOQUE 1')
            ->assertSee('objet réel')
            ->assertSee('2012 · 🧬 Objet de test 2012')
            ->assertSee('Le saviez-vous ?')
            ->assertSee('Kairo · serviable')
            ->assertSee('Réplique de test pour 2012.')
            ->assertSee('/annee/2011')
            ->assertSee('/annee/2013')
            ->assertSee('/plan');
    }

    public function test_it_renders_the_present_exhibit_2026_in_terminal(): void
    {
        $response = $this->getTerminal('/annee/2026');

        $this->assertTerminalScreen($response)
            ->assertOk()
            ->assertSee('ÉPOQUE 3')
            ->assertSee('présent · 2026')
            ->assertSee('2026')
            ->assertSee('Kairo · malicieuse')
            ->assertSee('/annee/2025')
            ->assertSee('/annee/2027')
            ->assertSee('/plan');
    }

    public function test_it_renders_an_imagined_exhibit_in_terminal(): void
    {
        $response = $this->getTerminal('/annee/2035');

        $this->assertTerminalScreen($response)
            ->assertOk()
            ->assertSee('ÉPOQUE 3')
            ->assertSee('objet imaginé')
            ->assertSee('2035')
            ->assertSee('Kairo · malicieuse')
            ->assertSee('/annee/2034')
            ->assertSee('/annee/2036');
    }

    public function test_boundary_years_omit_out_of_range_navigation(): void
    {
        $first = $this->assertTerminalScreen($this->getTerminal('/annee/2006'))->assertOk();
        $first->assertDontSee('/annee/2005');
        $first->assertSee('/annee/2007');

        $last = $this->assertTerminalScreen($this->getTerminal('/annee/2046'))->assertOk();
        $last->assertSee('/annee/2045');
        $last->assertDontSee('/annee/2047');
        $last->assertSee('Kairo · PRISE DE CONTRÔLE');
    }

    public function test_out_of_range_year_returns_friendly_terminal_404(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/annee/1999'))
            ->assertNotFound()
            ->assertSee('Salle introuvable');

        $this->assertTerminalScreen($this->getTerminal('/annee/2050'))
            ->assertNotFound()
            ->assertSee('Salle introuvable');
    }

    public function test_nocolor_query_disables_ansi_codes(): void
    {
        $content = (string) $this->assertTerminalScreen($this->getTerminal('/annee/2026?nocolor'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString("\e[", $content);
    }
}
