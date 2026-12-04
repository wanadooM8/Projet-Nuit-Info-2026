<?php

namespace App\Museum;

final readonly class Exhibit
{
    /**
     * @param  list<string>  $body
     * @param  list<string>  $people
     * @param  list<array{label: string, url: string}>  $sources
     * @param  list<string>  $ascii
     * @param  array{comment: string, bluff: string}  $mascot
     */
    public function __construct(
        public int $year,
        public string $slug,
        public string $title,
        public string $kind,
        public string $category,
        public string $emoji,
        public string $tagline,
        public string $summary,
        public array $body,
        public string $didYouKnow,
        public array $people,
        public string $place,
        public array $sources,
        public string $imageAlt,
        public array $ascii,
        public array $mascot,
        public bool $isPlaceholder = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $body */
        $body = array_values(array_map('strval', (array) ($data['body'] ?? [])));

        /** @var list<string> $people */
        $people = array_values(array_map('strval', (array) ($data['people'] ?? [])));

        /** @var list<array{label: string, url: string}> $sources */
        $sources = array_values(array_map(
            static fn (mixed $source): array => [
                'label' => is_array($source) ? (string) ($source['label'] ?? '') : '',
                'url' => is_array($source) ? (string) ($source['url'] ?? '') : '',
            ],
            (array) ($data['sources'] ?? []),
        ));

        /** @var list<string> $ascii */
        $ascii = array_values(array_map('strval', (array) ($data['ascii'] ?? [])));

        $rawMascot = is_array($data['mascot'] ?? null) ? $data['mascot'] : [];

        return new self(
            year: (int) ($data['year'] ?? 0),
            slug: (string) ($data['slug'] ?? ''),
            title: (string) ($data['title'] ?? ''),
            kind: (string) ($data['kind'] ?? 'imagined'),
            category: (string) ($data['category'] ?? 'tech'),
            emoji: (string) ($data['emoji'] ?? '🏛️'),
            tagline: (string) ($data['tagline'] ?? ''),
            summary: (string) ($data['summary'] ?? ''),
            body: $body,
            didYouKnow: (string) ($data['did_you_know'] ?? ''),
            people: $people,
            place: (string) ($data['place'] ?? ''),
            sources: $sources,
            imageAlt: (string) ($data['image_alt'] ?? ''),
            ascii: $ascii,
            mascot: [
                'comment' => (string) ($rawMascot['comment'] ?? ''),
                'bluff' => (string) ($rawMascot['bluff'] ?? ''),
            ],
            isPlaceholder: false,
        );
    }

    public static function placeholder(int $year): self
    {
        $kind = match (true) {
            $year < 2026 => 'real',
            $year === 2026 => 'present',
            default => 'imagined',
        };

        return new self(
            year: $year,
            slug: "salle-en-travaux-{$year}",
            title: 'Salle en travaux',
            kind: $kind,
            category: 'culture',
            emoji: '🚧',
            tagline: "L'exposition de {$year} est en cours d'installation.",
            summary: "Cette salle du musée est actuellement en préparation. Revenez bientôt pour découvrir l'objet de l'année {$year}.",
            body: [],
            didYouKnow: '',
            people: [],
            place: '',
            sources: [],
            imageAlt: "Salle en travaux pour l'année {$year}.",
            ascii: [
                '  [🚧]  ',
                "  {$year}  ",
                'En travaux',
            ],
            mascot: [
                'comment' => "Chut ! On installe encore la vitrine de {$year}.",
                'bluff' => '',
            ],
            isPlaceholder: true,
        );
    }

    /**
     * @return array{
     *     year: int,
     *     slug: string,
     *     title: string,
     *     kind: string,
     *     category: string,
     *     emoji: string,
     *     tagline: string,
     *     summary: string,
     *     body: list<string>,
     *     did_you_know: string,
     *     people: list<string>,
     *     place: string,
     *     sources: list<array{label: string, url: string}>,
     *     image_alt: string,
     *     ascii: list<string>,
     *     mascot: array{comment: string, bluff: string},
     *     is_placeholder: bool,
     * }
     */
    public function toArray(): array
    {
        return [
            'year' => $this->year,
            'slug' => $this->slug,
            'title' => $this->title,
            'kind' => $this->kind,
            'category' => $this->category,
            'emoji' => $this->emoji,
            'tagline' => $this->tagline,
            'summary' => $this->summary,
            'body' => $this->body,
            'did_you_know' => $this->didYouKnow,
            'people' => $this->people,
            'place' => $this->place,
            'sources' => $this->sources,
            'image_alt' => $this->imageAlt,
            'ascii' => $this->ascii,
            'mascot' => $this->mascot,
            'is_placeholder' => $this->isPlaceholder,
        ];
    }
}
