<?php

namespace App\Ai;

use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

/**
 * « Cerveau » de Kairo (SPEC.md § 9.8) : aucune IA générative, aucun appel réseau.
 *
 * Choisit et assemble des phrases pré-écrites (`resources/content/mascot/brain.json`) selon
 * l'objet, l'année, la malice et le niveau débutant ↔ expert. Le choix est déterministe :
 * même entrée, même sortie.
 */
final class MascotBrain
{
    public const LEVELS = ['beginner', 'expert'];

    /**
     * @var array{
     *     bluff: array<int, list<string>>,
     *     explain: array{
     *         beginner: array{intros: list<string>, glossary: array<string, string>},
     *         expert: array{intros: list<string>},
     *     },
     *     reviews: array<string, array{keywords: list<string>, ideal_length: array{0: int, 1: int}}>,
     * }|null
     */
    private ?array $lines = null;

    private string $path;

    public function __construct(private ExhibitRepository $repository, ?string $path = null)
    {
        $this->path = $path ?? resource_path('content/mascot/brain.json');
    }

    /**
     * Fausse affirmation plausible sur l'objet : celle de la fiche si elle existe, sinon un
     * modèle au ton de la malice de l'année, avec une date volontairement fausse.
     */
    public function bluffAbout(Exhibit $exhibit): string
    {
        if (trim($exhibit->mascot['bluff']) !== '') {
            return $exhibit->mascot['bluff'];
        }

        $malice = $this->repository->maliceFor($exhibit->year);
        $bluffs = $this->lines()['bluff'];
        $templates = $bluffs[$malice] ?? $bluffs[0] ?? [];

        if ($templates === []) {
            return '';
        }

        $template = $this->pick($templates, $exhibit->slug);

        return strtr($template, [
            '{title}' => $exhibit->title,
            '{year}' => (string) $exhibit->year,
            '{other_year}' => (string) $this->wrongYear($exhibit->year, $exhibit->slug),
        ]);
    }

    /**
     * Présente un texte pour un débutant (jargon expliqué entre parenthèses, une fois par terme)
     * ou pour un expert (texte brut, sans glose).
     */
    public function explainFor(string $level, string $text): string
    {
        $this->assertLevel($level);

        $settings = $this->lines()['explain'][$level];
        $intro = $this->pick($settings['intros'], $level.$text);

        if ($level === 'beginner') {
            $text = $this->annotateJargon($text, $settings['glossary'] ?? []);
        }

        return trim($intro.' '.$text);
    }

    /**
     * Trie des avis pour un niveau, par règles simples : note, mots-clés du niveau, longueur
     * adaptée. Tri stable : à score égal, l'ordre d'origine est gardé.
     *
     * @template TReview of array<string, mixed>
     *
     * @param  list<TReview>  $reviews
     * @return list<TReview>
     */
    public function rankReviews(array $reviews, string $level): array
    {
        $this->assertLevel($level);

        $rules = $this->lines()['reviews'][$level];
        $scored = [];

        foreach ($reviews as $position => $review) {
            $scored[] = [
                'review' => $review,
                'score' => $this->reviewScore($review, $rules),
                'position' => $position,
            ];
        }

        usort($scored, static fn (array $a, array $b): int => [$b['score'], $a['position']] <=> [$a['score'], $b['position']]);

        return array_map(static fn (array $entry): array => $entry['review'], $scored);
    }

    /**
     * @param  array<string, mixed>  $review
     * @param  array{keywords: list<string>, ideal_length: array{0: int, 1: int}}  $rules
     */
    private function reviewScore(array $review, array $rules): int
    {
        $text = (string) ($review['text'] ?? $review['body'] ?? $review['comment'] ?? '');
        $rating = max(0, min(5, (int) ($review['rating'] ?? 3)));
        $length = mb_strlen(trim($text));

        if ($length === 0) {
            return $rating * 2 - 3;
        }

        $hits = 0;

        foreach ($rules['keywords'] as $keyword) {
            if (preg_match($this->termPattern([$keyword]), $text) === 1) {
                $hits++;
            }
        }

        [$min, $max] = $rules['ideal_length'];
        $lengthBonus = $length >= $min && $length <= $max ? 2 : 0;

        return $rating * 2 + min(5, $hits) * 3 + $lengthBonus;
    }

    /**
     * @param  array<string, string>  $glossary
     */
    private function annotateJargon(string $text, array $glossary): string
    {
        if ($glossary === []) {
            return $text;
        }

        $terms = array_keys($glossary);
        $lookup = [];

        foreach ($glossary as $term => $definition) {
            $lookup[mb_strtolower($term)] = $definition;
        }

        $explained = [];

        return (string) preg_replace_callback(
            $this->termPattern($terms),
            static function (array $match) use ($lookup, &$explained): string {
                $key = mb_strtolower($match[0]);

                if (isset($explained[$key]) || ! isset($lookup[$key])) {
                    return $match[0];
                }

                $explained[$key] = true;

                return "{$match[0]} ({$lookup[$key]})";
            },
            $text,
        );
    }

    /**
     * Motif qui trouve des termes entiers (accents compris), les plus longs d'abord.
     *
     * @param  list<string>  $terms
     */
    private function termPattern(array $terms): string
    {
        usort($terms, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        $alternatives = implode('|', array_map(static fn (string $term): string => preg_quote($term, '/'), $terms));

        return '/(?<![\p{L}\p{N}-])(?:'.$alternatives.')(?![\p{L}\p{N}-])/iu';
    }

    /**
     * Une année plausible mais fausse : de 2 à 7 ans d'écart, jamais l'année réelle.
     */
    private function wrongYear(int $year, string $seed): int
    {
        $offset = 2 + crc32($seed) % 6;

        return crc32($seed.'sens') % 2 === 0 ? $year - $offset : $year + $offset;
    }

    /**
     * @param  list<string>  $choices
     */
    private function pick(array $choices, string $seed): string
    {
        if ($choices === []) {
            return '';
        }

        return $choices[crc32($seed) % count($choices)];
    }

    private function assertLevel(string $level): void
    {
        if (! in_array($level, self::LEVELS, true)) {
            throw new InvalidArgumentException("Niveau inconnu : {$level} (attendu : ".implode(', ', self::LEVELS).').');
        }
    }

    /**
     * @return array{
     *     bluff: array<int, list<string>>,
     *     explain: array{
     *         beginner: array{intros: list<string>, glossary: array<string, string>},
     *         expert: array{intros: list<string>},
     *     },
     *     reviews: array<string, array{keywords: list<string>, ideal_length: array{0: int, 1: int}}>,
     * }
     */
    private function lines(): array
    {
        if ($this->lines !== null) {
            return $this->lines;
        }

        $raw = is_file($this->path) ? file_get_contents($this->path) : false;

        if ($raw === false) {
            throw new RuntimeException("Phrases de Kairo introuvables : {$this->path}");
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("JSON invalide dans {$this->path} : {$exception->getMessage()}", 0, $exception);
        }

        if (! is_array($decoded) || ! isset($decoded['bluff'], $decoded['explain']['beginner'], $decoded['explain']['expert'], $decoded['reviews']['beginner'], $decoded['reviews']['expert'])) {
            throw new RuntimeException("Structure invalide dans {$this->path}.");
        }

        /** @var array{bluff: array<int, list<string>>, explain: array{beginner: array{intros: list<string>, glossary: array<string, string>}, expert: array{intros: list<string>}}, reviews: array<string, array{keywords: list<string>, ideal_length: array{0: int, 1: int}}>} $decoded */
        return $this->lines = $decoded;
    }
}
