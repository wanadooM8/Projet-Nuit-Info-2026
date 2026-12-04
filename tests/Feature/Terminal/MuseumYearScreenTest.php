<?php

namespace Tests\Feature\Terminal;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Theme;
use App\Terminal\Ui\BigDigits;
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
            ->assertSee('2012 · objet réel')
            ->assertSee('Objet de test 2012')
            ->assertSee('Une phrase de test pour la plaque.')
            ->assertSee('Paragraphe de test 2.')
            ->assertSee('https://example.com/source')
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

    public function test_the_exhibit_sits_on_its_era_podium_next_to_its_plaque(): void
    {
        $lines = explode("\n", (string) $this->assertTerminalScreen($this->getTerminal('/annee/2020?nocolor'))->getContent());
        $hero = implode("\n", array_slice($lines, 0, 20));

        $this->assertMatchesRegularExpression('/◄█+►/u', $hero, 'Socle hexagonal de l\'époque 2');
        $this->assertStringContainsString(trim(BigDigits::render(new Canvas(colors: false), '2020')[0]), $hero, 'Année de la plaque en grands chiffres');
        $this->assertMatchesRegularExpression('/^.{36}Les vaccins à ARN messager/um', $hero, 'Plaque à droite du podium');
    }

    public function test_the_bottom_of_the_room_tells_where_you_are_and_what_to_type(): void
    {
        $content = (string) $this->assertTerminalScreen($this->getTerminal('/annee/2012?nocolor'))->getContent();
        $bottom = implode("\n", array_slice(explode("\n", rtrim($content)), -20));

        $this->assertStringContainsString('vous êtes en 2012', $bottom);
        $this->assertStringContainsString('Kairo · serviable', $bottom);
        $this->assertStringContainsString('♥ Votes pour 2012 : 0', $bottom);
        $this->assertStringContainsString('/annee/2011', $bottom);
        $this->assertStringContainsString('/annee/2013', $bottom);
        $this->assertStringContainsString('/plan', $bottom);
        $this->assertMatchesRegularExpression('#curl -sL -d "" \S+/annee/2012/vote#', $bottom);
    }

    public function test_each_command_fits_on_its_line_with_the_public_url(): void
    {
        $content = (string) $this->assertTerminalScreen($this->getTerminal('https://projet-nuit-info.alwaysdata.net/annee/2012?nocolor'))->getContent();

        $this->assertStringContainsString("  ◄ 2011  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2011\n", $content);
        $this->assertStringContainsString("  ► 2013  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2013\n", $content);
        $this->assertStringContainsString("  ≡ plan  curl -sL https://projet-nuit-info.alwaysdata.net/plan\n", $content);
        $this->assertStringContainsString("  ♥ vote  curl -sL -d \"\" https://projet-nuit-info.alwaysdata.net/annee/2012/vote\n", $content);
    }

    public function test_kairo_takes_over_the_era_band_from_malice_4(): void
    {
        $alert = Theme::sgr('alert', background: true);

        $band2041 = strtok((string) $this->assertTerminalScreen($this->getTerminal('/annee/2041'))->getContent(), "\n");
        $band2044 = strtok((string) $this->assertTerminalScreen($this->getTerminal('/annee/2044'))->getContent(), "\n");

        $this->assertStringNotContainsString(";{$alert}m", (string) $band2041);
        $this->assertStringContainsString(";{$alert}m", (string) $band2044);
        $this->assertStringContainsString('ÉPOQUE 4', (string) $band2044);
        $this->assertStringContainsString('2044 · objet imaginé', (string) $band2044);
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
