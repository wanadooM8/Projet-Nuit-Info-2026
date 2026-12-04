<?php

namespace App\Console\Commands;

use App\Museum\ExhibitRepository;
use Illuminate\Console\Command;
use JsonException;

class CheckMuseumContentCommand extends Command
{
    private const ALLOWED_KINDS = ['real', 'present', 'imagined'];

    private const ALLOWED_CATEGORIES = [
        'science',
        'tech',
        'ia',
        'espace',
        'sante',
        'environnement',
        'societe',
        'culture',
    ];

    protected $signature = 'museum:check-content {--path= : Chemin vers le dossier de contenu du musée}';

    protected $description = 'Vérifie la validité et la complétude des fiches du musée (2006–2046).';

    public function handle(): int
    {
        $pathOption = $this->option('path');
        $contentPath = is_string($pathOption) && $pathOption !== ''
            ? rtrim($pathOption, '/\\')
            : resource_path('content');

        $errors = [];
        $eraByYear = $this->validateErasFile($contentPath, $errors);

        foreach (range(ExhibitRepository::MIN_YEAR, ExhibitRepository::MAX_YEAR) as $year) {
            $eraId = $eraByYear[$year] ?? $this->fallbackEraFor($year);
            $filePath = $contentPath.DIRECTORY_SEPARATOR.'exhibits'.DIRECTORY_SEPARATOR."era-{$eraId}".DIRECTORY_SEPARATOR."{$year}.json";

            if (! is_file($filePath)) {
                $errors[] = "Année {$year} : fichier manquant (exhibits/era-{$eraId}/{$year}.json).";

                continue;
            }

            $raw = file_get_contents($filePath);

            if ($raw === false) {
                $errors[] = "Année {$year} : impossible de lire le fichier.";

                continue;
            }

            try {
                $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                $errors[] = "Année {$year} : JSON invalide ({$exception->getMessage()}).";

                continue;
            }

            if (! is_array($data)) {
                $errors[] = "Année {$year} : le JSON doit être un objet.";

                continue;
            }

            $this->validateExhibit($year, $data, $errors);
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->error($error);
            }

            $this->error(count($errors).' erreur(s) détectée(s) dans le contenu du musée.');

            return self::FAILURE;
        }

        $this->info('Contenu du musée valide (41 salles vérifiées).');

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $errors
     * @return array<int, int>
     */
    private function validateErasFile(string $contentPath, array &$errors): array
    {
        $erasPath = $contentPath.DIRECTORY_SEPARATOR.'eras.json';
        $eraByYear = [];

        if (! is_file($erasPath)) {
            $errors[] = 'eras.json : fichier manquant.';

            return $eraByYear;
        }

        $raw = file_get_contents($erasPath);

        if ($raw === false) {
            $errors[] = 'eras.json : impossible de lire le fichier.';

            return $eraByYear;
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $errors[] = "eras.json : JSON invalide ({$exception->getMessage()}).";

            return $eraByYear;
        }

        if (! is_array($decoded)) {
            $errors[] = 'eras.json : le JSON doit être un objet.';

            return $eraByYear;
        }

        if (! is_array($decoded['eras'] ?? null) || count($decoded['eras']) !== 4) {
            $errors[] = 'eras.json : 4 époques attendues dans "eras".';
        } else {
            foreach ($decoded['eras'] as $index => $era) {
                if (! is_array($era)) {
                    $errors[] = "eras.json : l'époque #{$index} doit être un objet.";

                    continue;
                }

                $id = $era['id'] ?? null;
                $start = $era['start_year'] ?? null;
                $end = $era['end_year'] ?? null;

                if (! is_int($id) || ! is_string($era['name'] ?? null) || $era['name'] === '' || ! is_string($era['slug'] ?? null) || $era['slug'] === '' || ! is_int($start) || ! is_int($end)) {
                    $errors[] = "eras.json : champs invalides pour l'époque #{$index}.";

                    continue;
                }

                foreach (range($start, $end) as $year) {
                    $eraByYear[$year] = $id;
                }
            }
        }

        if (! is_array($decoded['malice'] ?? null)) {
            $errors[] = 'eras.json : table "malice" manquante.';
        } else {
            foreach (range(ExhibitRepository::MIN_YEAR, ExhibitRepository::MAX_YEAR) as $year) {
                $level = $decoded['malice'][(string) $year] ?? null;

                if (! is_int($level) || $level < 0 || $level > 5) {
                    $errors[] = "eras.json : niveau de malice invalide pour {$year} (attendu 0–5).";
                }
            }
        }

        return $eraByYear;
    }

    /**
     * @param  array<mixed>  $data
     * @param  list<string>  $errors
     */
    private function validateExhibit(int $expectedYear, array $data, array &$errors): void
    {
        if (($data['year'] ?? null) !== $expectedYear) {
            $errors[] = "Année {$expectedYear} : champ \"year\" attendu égal à {$expectedYear}.";
        }

        $requiredStrings = ['slug', 'title', 'emoji', 'tagline', 'summary', 'image_alt'];

        foreach ($requiredStrings as $field) {
            $value = $data[$field] ?? null;

            if (! is_string($value) || trim($value) === '') {
                $errors[] = "Année {$expectedYear} : champ obligatoire \"{$field}\" manquant ou vide.";
            }
        }

        $this->checkMaxLength($expectedYear, 'title', $data['title'] ?? null, 60, $errors);
        $this->checkMaxLength($expectedYear, 'tagline', $data['tagline'] ?? null, 70, $errors);
        $this->checkMaxLength($expectedYear, 'summary', $data['summary'] ?? null, 400, $errors);

        $kind = $data['kind'] ?? null;

        if (! is_string($kind) || ! in_array($kind, self::ALLOWED_KINDS, true)) {
            $errors[] = "Année {$expectedYear} : \"kind\" invalide (attendu : ".implode(', ', self::ALLOWED_KINDS).').';
        }

        $category = $data['category'] ?? null;

        if (! is_string($category) || ! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            $errors[] = "Année {$expectedYear} : \"category\" invalide (attendu : ".implode(', ', self::ALLOWED_CATEGORIES).').';
        }

        $body = $data['body'] ?? null;

        if (! is_array($body) || $body === []) {
            $errors[] = "Année {$expectedYear} : \"body\" doit être un tableau non vide de paragraphes.";
        } else {
            foreach ($body as $paragraph) {
                if (! is_string($paragraph) || trim($paragraph) === '') {
                    $errors[] = "Année {$expectedYear} : chaque élément de \"body\" doit être une chaîne non vide.";

                    break;
                }
            }
        }

        if (! is_string($data['did_you_know'] ?? null)) {
            $errors[] = "Année {$expectedYear} : \"did_you_know\" doit être une chaîne.";
        }

        if (! is_array($data['people'] ?? null)) {
            $errors[] = "Année {$expectedYear} : \"people\" doit être un tableau.";
        }

        if (! is_string($data['place'] ?? null)) {
            $errors[] = "Année {$expectedYear} : \"place\" doit être une chaîne.";
        }

        $sources = $data['sources'] ?? null;

        if (! is_array($sources)) {
            $errors[] = "Année {$expectedYear} : \"sources\" doit être un tableau.";
        } else {
            if ($kind === 'real' && $sources === []) {
                $errors[] = "Année {$expectedYear} : \"sources\" est obligatoire lorsque kind = real.";
            }

            foreach ($sources as $source) {
                if (! is_array($source) || ! is_string($source['label'] ?? null) || trim($source['label']) === '' || ! is_string($source['url'] ?? null) || trim($source['url']) === '') {
                    $errors[] = "Année {$expectedYear} : chaque source doit contenir \"label\" et \"url\" non vides.";

                    break;
                }
            }
        }

        $ascii = $data['ascii'] ?? null;

        if (! is_array($ascii)) {
            $errors[] = "Année {$expectedYear} : \"ascii\" doit être un tableau de lignes.";
        } else {
            if (count($ascii) > 10) {
                $errors[] = "Année {$expectedYear} : \"ascii\" dépasse 10 lignes (".count($ascii).').';
            }

            foreach ($ascii as $line) {
                if (! is_string($line)) {
                    $errors[] = "Année {$expectedYear} : chaque ligne de \"ascii\" doit être une chaîne.";

                    break;
                }

                if (mb_strlen($line) > 40) {
                    $errors[] = "Année {$expectedYear} : une ligne de \"ascii\" dépasse 40 colonnes.";

                    break;
                }
            }
        }

        $mascot = $data['mascot'] ?? null;

        if (! is_array($mascot) || ! is_string($mascot['comment'] ?? null) || trim($mascot['comment']) === '' || ! is_string($mascot['bluff'] ?? null)) {
            $errors[] = "Année {$expectedYear} : \"mascot\" doit contenir \"comment\" (non vide) et \"bluff\".";
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private function checkMaxLength(int $year, string $field, mixed $value, int $max, array &$errors): void
    {
        if (is_string($value) && mb_strlen($value) > $max) {
            $length = mb_strlen($value);
            $errors[] = "Année {$year} : \"{$field}\" dépasse {$max} caractères ({$length}).";
        }
    }

    private function fallbackEraFor(int $year): int
    {
        return match (true) {
            $year <= 2015 => 1,
            $year <= 2025 => 2,
            $year <= 2035 => 3,
            default => 4,
        };
    }
}
