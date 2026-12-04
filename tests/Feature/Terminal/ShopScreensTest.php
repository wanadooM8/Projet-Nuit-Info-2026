<?php

namespace Tests\Feature\Terminal;

use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

class ShopScreensTest extends TestCase
{
    use InteractsWithTerminal;

    private const SLUGS = [
        'chaussettes-rs-100-lot-de-3',
        'velo-gravel-grvl-af-apex',
        'replique-smartphone-tactile-2007',
        'maquette-helicoptere-martien-2021',
        'bouture-de-kelp-2040',
    ];

    public function test_the_shop_window_lists_every_product_with_its_price_and_command(): void
    {
        $response = $this->assertTerminalScreen($this->getTerminal('/boutique?nocolor'))
            ->assertOk()
            ->assertSee('LA BOUTIQUE DU MUSÉE')
            ->assertSee('rien à payer')
            ->assertSee('Chaussettes de sport hautes RS 100, lot de 3')
            ->assertSee('3,79 €')
            ->assertSee('1 149,99 €')
            ->assertSee('2 040 €')
            ->assertSee('fiche technique')
            ->assertSee('souvenir numéroté');

        foreach (self::SLUGS as $slug) {
            $response->assertSee('/boutique/'.$slug);
        }
    }

    public function test_every_product_sheet_passes_the_terminal_checks_in_every_palette(): void
    {
        foreach (self::SLUGS as $slug) {
            foreach (['?nocolor', '', '?couleurs=16'] as $query) {
                $this->assertTerminalScreen($this->getTerminal('/boutique/'.$slug.$query))->assertOk();
            }
        }

        $this->assertTerminalScreen($this->getTerminal('/boutique?couleurs=16'))->assertOk();
    }

    public function test_the_sheet_layout_changes_with_the_product_profile(): void
    {
        $this->getTerminal('/boutique/chaussettes-rs-100-lot-de-3?nocolor')
            ->assertSee('BOUTIQUE · AU QUOTIDIEN')
            ->assertSee('le lot')
            ->assertSee('1,26 € la paire')
            ->assertSee('Couleurs et tailles')
            ->assertSee('Empreinte carbone')
            ->assertSee('4,76/5 sur 6 927 avis Decathlon');

        $this->getTerminal('/boutique/velo-gravel-grvl-af-apex?nocolor')
            ->assertSee('BOUTIQUE · FICHE TECHNIQUE')
            ->assertSee('au lieu de 1 349,99 €')
            ->assertSee('┌─ Fiche technique', false)
            ->assertSee('2,5 à 3,5 bar')
            ->assertSee('Géométrie par taille')
            ->assertSee('Stock par taille');

        $this->getTerminal('/boutique/replique-smartphone-tactile-2007?nocolor')
            ->assertSee('BOUTIQUE · SOUVENIR NUMÉROTÉ')
            ->assertSee('Certificat d\'authenticité', false)
            ->assertSee('exemplaire n° 7 sur 2007')
            ->assertSee('Salle 2007')
            ->assertSee('/annee/2007');

        $this->getTerminal('/boutique/bouture-de-kelp-2040?nocolor')
            ->assertSee('BOUTIQUE · OBJET DU FUTUR')
            ->assertSee('Croissance en mer')
            ->assertSee('Kairo · menaçante')
            ->assertSee('Rien n\'est vendu ici.', false);
    }

    public function test_demo_reviews_are_flagged_and_nothing_is_for_sale(): void
    {
        $this->getTerminal('/boutique/maquette-helicoptere-martien-2021?nocolor')
            ->assertSee('Avis d\'exemple', false)
            ->assertSee('(prix indicatif)')
            ->assertSee('ne vend rien');
    }

    public function test_simple_mode_reads_as_linear_text(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/boutique/velo-gravel-grvl-af-apex?simple&nocolor'))
            ->assertOk()
            ->assertSee('Cadre : Aluminium 6061 double épaisseur')
            ->assertSee('Pression : 2,5 à 3,5 bar')
            ->assertDontSee('┌', false);

        $this->assertTerminalScreen($this->getTerminal('/boutique/chaussettes-rs-100-lot-de-3?simple&nocolor'))
            ->assertOk()
            ->assertSee('3,79 € (prix indicatif)');
    }

    public function test_an_unknown_product_is_a_terminal_404(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/boutique/objet-inconnu?nocolor'))->assertNotFound();
    }
}
