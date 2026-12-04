<?php

namespace App\Museum;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class ExhibitRepository
{
    public const MIN_YEAR = 2006;

    public const MAX_YEAR = 2046;

    private string $contentPath;

    /** @var array<int, Era>|null */
    private ?array $eras = null;

    /** @var array<int, int>|null */
    private ?array $maliceMap = null;

    /** @var array<int, Exhibit> */
    private array $exhibits = [];

    public function __construct(?string $contentPath = null)
    {
        $this->contentPath = rtrim($contentPath ?? resource_path('content'), '/\\');
    }

    /**
     * @return array<int, Era>
     */
    public function eras(): array
    {
        $this->loadErasConfig();

        return $this->eras ?? [];
    }

    /**
     * @return array<int, Exhibit>
     */
    public function all(): array
    {
        $exhibits = [];

        foreach (range(self::MIN_YEAR, self::MAX_YEAR) as $year) {
            $exhibits[$year] = $this->find($year);
        }

        return $exhibits;
    }

    public function find(int $year): Exhibit
    {
        $this->assertValidYear($year);

        if (isset($this->exhibits[$year])) {
            return $this->exhibits[$year];
        }

        $era = $this->eraFor($year);
        $path = $this->exhibitPath($era->id, $year);

        if (! is_file($path)) {
            return $this->exhibits[$year] = Exhibit::placeholder($year);
        }

        $raw = file_get_contents($path);

        if ($raw === false) {
            throw new RuntimeException("Impossible de lire la fiche {$path}.");
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("JSON invalide dans {$path} : {$exception->getMessage()}", 0, $exception);
        }

        if (! is_array($data)) {
            throw new RuntimeException("Format JSON invalide dans {$path}.");
        }

        return $this->exhibits[$year] = Exhibit::fromArray($data);
    }

    /**
     * @return list<Exhibit>
     */
    public function forEra(int $eraId): array
    {
        $eras = $this->eras();

        if (! isset($eras[$eraId])) {
            throw new InvalidArgumentException("Époque inconnue : {$eraId}");
        }

        $exhibits = [];

        foreach ($eras[$eraId]->years() as $year) {
            $exhibits[] = $this->find($year);
        }

        return $exhibits;
    }

    public function previous(int $year): ?Exhibit
    {
        $this->assertValidYear($year);

        if ($year <= self::MIN_YEAR) {
            return null;
        }

        return $this->find($year - 1);
    }

    public function next(int $year): ?Exhibit
    {
        $this->assertValidYear($year);

        if ($year >= self::MAX_YEAR) {
            return null;
        }

        return $this->find($year + 1);
    }

    public function eraFor(int $year): Era
    {
        $this->assertValidYear($year);

        foreach ($this->eras() as $era) {
            if ($era->containsYear($year)) {
                return $era;
            }
        }

        throw new RuntimeException("Aucune époque trouvée pour l'année {$year}.");
    }

    public function maliceFor(int $year): int
    {
        $this->assertValidYear($year);
        $this->loadErasConfig();

        if (! isset($this->maliceMap[$year])) {
            throw new RuntimeException("Aucun niveau de malice défini pour l'année {$year}.");
        }

        return $this->maliceMap[$year];
    }

    public function contentPath(): string
    {
        return $this->contentPath;
    }

    private function exhibitPath(int $eraId, int $year): string
    {
        return $this->contentPath.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR."era-{$eraId}".DIRECTORY_SEPARATOR."{$year}.json";
    }

    private function assertValidYear(int $year): void
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            throw new InvalidArgumentException("Année hors du musée ({$year}) : attendue entre ".self::MIN_YEAR.' et '.self::MAX_YEAR.'.');
        }
    }

    private function loadErasConfig(): void
    {
        if ($this->eras !== null && $this->maliceMap !== null) {
            return;
        }

        $path = $this->contentPath.DIRECTORY_SEPARATOR.'eras.json';

        if (! is_file($path)) {
            throw new RuntimeException("Fichier eras.json introuvable : {$path}");
        }

        $raw = file_get_contents($path);

        if ($raw === false) {
            throw new RuntimeException("Impossible de lire {$path}.");
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("JSON invalide dans {$path} : {$exception->getMessage()}", 0, $exception);
        }

        if (! is_array($decoded) || ! is_array($decoded['eras'] ?? null) || ! is_array($decoded['malice'] ?? null)) {
            throw new RuntimeException("Structure invalide dans {$path}.");
        }

        $eras = [];

        foreach ($decoded['eras'] as $eraData) {
            if (! is_array($eraData)) {
                continue;
            }

            /** @var array{id: int, name: string, slug: string, start_year: int, end_year: int} $eraData */
            $era = Era::fromArray($eraData);
            $eras[$era->id] = $era;
        }

        $maliceMap = [];

        foreach ($decoded['malice'] as $yearKey => $level) {
            $maliceMap[(int) $yearKey] = (int) $level;
        }

        $this->eras = $eras;
        $this->maliceMap = $maliceMap;
    }
}
