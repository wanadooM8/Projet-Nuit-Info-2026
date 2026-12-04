<?php

namespace App\Museum;

final readonly class Era
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $startYear,
        public int $endYear,
    ) {}

    /**
     * @param  array{id: int, name: string, slug: string, start_year: int, end_year: int}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            name: (string) $data['name'],
            slug: (string) $data['slug'],
            startYear: (int) $data['start_year'],
            endYear: (int) $data['end_year'],
        );
    }

    public function containsYear(int $year): bool
    {
        return $year >= $this->startYear && $year <= $this->endYear;
    }

    /**
     * @return list<int>
     */
    public function years(): array
    {
        return range($this->startYear, $this->endYear);
    }

    /**
     * @return array{id: int, name: string, slug: string, start_year: int, end_year: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'start_year' => $this->startYear,
            'end_year' => $this->endYear,
        ];
    }
}
