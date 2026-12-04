<?php

namespace Tests\Unit\Museum;

use App\Museum\Era;
use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use InvalidArgumentException;
use Tests\TestCase;

class ExhibitRepositoryTest extends TestCase
{
    private string $tempContentDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempContentDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'museum_repo_test_'.uniqid();
        mkdir($this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-1', 0777, true);
        mkdir($this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-3', 0777, true);

        copy(
            resource_path('content/eras.json'),
            $this->tempContentDir.DIRECTORY_SEPARATOR.'eras.json',
        );
        copy(
            base_path('tests/Fixtures/exhibits/era-1/2012.json'),
            $this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-1'.DIRECTORY_SEPARATOR.'2012.json',
        );
        copy(
            base_path('tests/Fixtures/exhibits/era-3/2026.json'),
            $this->tempContentDir.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR.'era-3'.DIRECTORY_SEPARATOR.'2026.json',
        );
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->tempContentDir);

        parent::tearDown();
    }

    public function test_it_is_registered_as_a_singleton_in_container(): void
    {
        $first = $this->app->make(ExhibitRepository::class);
        $second = $this->app->make(ExhibitRepository::class);

        $this->assertSame($first, $second);
    }

    public function test_it_loads_fixture_exhibit_and_memoizes_it(): void
    {
        $repository = new ExhibitRepository($this->tempContentDir);

        $first = $repository->find(2012);
        $second = $repository->find(2012);

        $this->assertInstanceOf(Exhibit::class, $first);
        $this->assertSame($first, $second);
        $this->assertFalse($first->isPlaceholder);
        $this->assertSame('Objet de test 2012', $first->title);
        $this->assertSame('real', $first->kind);
        $this->assertSame('sante', $first->category);
        $this->assertSame('🧬', $first->emoji);
        $this->assertCount(1, $first->sources);
    }

    public function test_it_returns_placeholder_for_missing_year_file(): void
    {
        $repository = new ExhibitRepository($this->tempContentDir);

        $exhibit = $repository->find(2006);

        $this->assertTrue($exhibit->isPlaceholder);
        $this->assertSame(2006, $exhibit->year);
        $this->assertSame('Salle en travaux', $exhibit->title);
    }

    public function test_it_returns_all_41_exhibits_and_filters_by_era(): void
    {
        $repository = new ExhibitRepository($this->tempContentDir);

        $all = $repository->all();

        $this->assertCount(41, $all);
        $this->assertArrayHasKey(2006, $all);
        $this->assertArrayHasKey(2046, $all);

        $this->assertCount(10, $repository->forEra(1));
        $this->assertCount(10, $repository->forEra(2));
        $this->assertCount(10, $repository->forEra(3));
        $this->assertCount(11, $repository->forEra(4));
    }

    public function test_it_resolves_previous_and_next_exhibits(): void
    {
        $repository = new ExhibitRepository($this->tempContentDir);

        $this->assertNull($repository->previous(2006));
        $this->assertSame(2007, $repository->next(2006)?->year);

        $this->assertSame(2011, $repository->previous(2012)?->year);
        $this->assertSame(2013, $repository->next(2012)?->year);

        $this->assertSame(2045, $repository->previous(2046)?->year);
        $this->assertNull($repository->next(2046));
    }

    public function test_it_resolves_era_and_malice_for_each_period(): void
    {
        $repository = new ExhibitRepository($this->tempContentDir);

        $era1 = $repository->eraFor(2006);
        $this->assertInstanceOf(Era::class, $era1);
        $this->assertSame(1, $era1->id);
        $this->assertSame(0, $repository->maliceFor(2006));
        $this->assertSame(0, $repository->maliceFor(2015));

        $this->assertSame(2, $repository->eraFor(2016)->id);
        $this->assertSame(1, $repository->maliceFor(2016));
        $this->assertSame(1, $repository->maliceFor(2025));

        $this->assertSame(3, $repository->eraFor(2026)->id);
        $this->assertSame(2, $repository->maliceFor(2026));
        $this->assertSame(2, $repository->maliceFor(2035));

        $this->assertSame(4, $repository->eraFor(2036)->id);
        $this->assertSame(3, $repository->maliceFor(2036));
        $this->assertSame(3, $repository->maliceFor(2041));
        $this->assertSame(4, $repository->maliceFor(2042));
        $this->assertSame(4, $repository->maliceFor(2045));
        $this->assertSame(5, $repository->maliceFor(2046));
    }

    public function test_it_throws_on_out_of_range_year(): void
    {
        $repository = new ExhibitRepository($this->tempContentDir);

        $this->expectException(InvalidArgumentException::class);

        $repository->find(2005);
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
