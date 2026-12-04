<?php

namespace Tests\Feature\Museum;

use App\Museum\ExhibitRepository;
use Tests\TestCase;

class CheckContentCommandTest extends TestCase
{
    private string $tempContentDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempContentDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'museum_cmd_test_'.uniqid();
        mkdir($this->tempContentDir, 0777, true);
        copy(
            resource_path('content/eras.json'),
            $this->tempContentDir.DIRECTORY_SEPARATOR.'eras.json',
        );

        foreach (range(ExhibitRepository::MIN_YEAR, ExhibitRepository::MAX_YEAR) as $year) {
            $eraId = $this->eraFor($year);
            $dir = $this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR."era-{$eraId}";

            if (! is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            $kind = match (true) {
                $year < 2026 => 'real',
                $year === 2026 => 'present',
                default => 'imagined',
            };

            $payload = [
                'year' => $year,
                'slug' => "objet-{$year}",
                'title' => "Objet {$year}",
                'kind' => $kind,
                'category' => 'tech',
                'emoji' => '✨',
                'tagline' => "Accroche courte {$year}.",
                'summary' => "Résumé valide pour l'année {$year}.",
                'body' => ["Paragraphe pour {$year}."],
                'did_you_know' => 'Anecdote.',
                'people' => ['Personne'],
                'place' => 'Paris',
                'sources' => $kind === 'real' ? [['label' => 'Source', 'url' => 'https://example.com']] : [],
                'image_alt' => "Illustration {$year}.",
                'ascii' => ['  *  ', " {$year} "],
                'mascot' => [
                    'comment' => "Commentaire {$year}.",
                    'bluff' => "Bluff {$year}.",
                ],
            ];

            file_put_contents(
                $dir.DIRECTORY_SEPARATOR."{$year}.json",
                json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            );
        }
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->tempContentDir);

        parent::tearDown();
    }

    public function test_command_succeeds_when_all_41_exhibits_are_valid(): void
    {
        $this->artisan('museum:check-content', ['--path' => $this->tempContentDir])
            ->expectsOutputToContain('Contenu du musée valide (41 salles vérifiées).')
            ->assertSuccessful();
    }

    public function test_command_fails_when_a_year_file_is_missing(): void
    {
        unlink($this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-1'.DIRECTORY_SEPARATOR.'2010.json');

        $this->artisan('museum:check-content', ['--path' => $this->tempContentDir])
            ->expectsOutputToContain('Année 2010 : fichier manquant')
            ->assertFailed();
    }

    public function test_command_fails_when_json_is_invalid(): void
    {
        file_put_contents(
            $this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-2'.DIRECTORY_SEPARATOR.'2020.json',
            '{invalid json',
        );

        $this->artisan('museum:check-content', ['--path' => $this->tempContentDir])
            ->expectsOutputToContain('Année 2020 : JSON invalide')
            ->assertFailed();
    }

    public function test_command_fails_when_real_exhibit_has_no_sources_or_exceeds_limits(): void
    {
        $path = $this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-1'.DIRECTORY_SEPARATOR.'2012.json';
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $data['sources'] = [];
        $data['title'] = str_repeat('a', 61);
        $data['tagline'] = str_repeat('b', 71);
        $data['summary'] = str_repeat('c', 401);
        $data['ascii'] = array_fill(0, 11, str_repeat('x', 41));

        file_put_contents($path, json_encode($data, JSON_THROW_ON_ERROR));

        $this->artisan('museum:check-content', ['--path' => $this->tempContentDir])
            ->expectsOutputToContain('Année 2012 : "sources" est obligatoire lorsque kind = real.')
            ->expectsOutputToContain('Année 2012 : "title" dépasse 60 caractères')
            ->expectsOutputToContain('Année 2012 : "tagline" dépasse 70 caractères')
            ->expectsOutputToContain('Année 2012 : "summary" dépasse 400 caractères')
            ->expectsOutputToContain('Année 2012 : "ascii" dépasse 10 lignes')
            ->expectsOutputToContain('Année 2012 : une ligne de "ascii" dépasse 40 colonnes.')
            ->assertFailed();
    }

    private function eraFor(int $year): int
    {
        return match (true) {
            $year <= 2015 => 1,
            $year <= 2025 => 2,
            $year <= 2035 => 3,
            default => 4,
        };
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = scandir($dir);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir.DIRECTORY_SEPARATOR.$item;

            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }
}
