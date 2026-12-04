<?php

namespace App\Shop;

use JsonException;
use RuntimeException;

/**
 * Catalogue de la boutique caméléon (`resources/content/shop/catalog.json`, SPEC.md § 9.9).
 *
 * Les produits restent des tableaux : ils partent tels quels vers Inertia, où chaque clé
 * de `sections` est rendue par son composant `<clé>.section.tsx`.
 *
 * @phpstan-type Product array{
 *     slug: string,
 *     source: string,
 *     profile: string,
 *     era: int,
 *     title: string,
 *     brand: string,
 *     tagline: string,
 *     price: array<string, mixed>,
 *     sections: list<string>,
 *     texts: array{beginner: string, expert: string},
 *     data: array<string, mixed>,
 *     reviews: list<array<string, mixed>>,
 *     related: list<string>,
 *     url?: string
 * }
 */
final class Catalog
{
    public const PROFILES = ['everyday', 'technical', 'collector', 'futuristic'];

    /** Première année de chaque époque (eras.json), pour le décor d'une fiche sans année propre. */
    private const ERA_FIRST_YEAR = [1 => 2006, 2 => 2016, 3 => 2026, 4 => 2036];

    private string $path;

    /** @var array{notice: string, products: array<string, Product>}|null */
    private ?array $catalog = null;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? resource_path('content/shop/catalog.json');
    }

    /**
     * @return list<Product>
     */
    public function all(): array
    {
        return array_values($this->load()['products']);
    }

    /**
     * @return Product|null
     */
    public function find(string $slug): ?array
    {
        return $this->load()['products'][$slug] ?? null;
    }

    public function notice(): string
    {
        return $this->load()['notice'];
    }

    /**
     * Année dont le décor accompagne la fiche : celle de l'objet exposé, sinon le début de son époque.
     *
     * @param  Product  $product
     */
    public function yearOf(array $product): int
    {
        $provenance = $product['data']['provenance'] ?? null;

        if (is_array($provenance) && is_int($provenance['year'] ?? null)) {
            return $provenance['year'];
        }

        return self::ERA_FIRST_YEAR[$product['era']] ?? 2026;
    }

    /**
     * Réplique en boutique de l'objet d'une année : le souvenir du musée dont la provenance
     * est cette salle (pas un simple « voir aussi »).
     *
     * @return array{slug: string, title: string}|null
     */
    public function replicaFor(int $year): ?array
    {
        foreach ($this->all() as $product) {
            if ($product['source'] === 'musee' && $this->yearOf($product) === $year) {
                return ['slug' => $product['slug'], 'title' => $product['title']];
            }
        }

        return null;
    }

    /**
     * Visuel du produit : SVG de la boutique (ART-06) ou, pour un souvenir, celui de sa salle.
     *
     * @param  Product  $product
     */
    public function imageOf(array $product): string
    {
        if ($product['source'] === 'musee') {
            return sprintf('/images/exhibits/era-%d/%d.svg', $product['era'], $this->yearOf($product));
        }

        return "/images/shop/{$product['slug']}.svg";
    }

    /**
     * @return array{notice: string, products: array<string, Product>}
     */
    private function load(): array
    {
        if ($this->catalog !== null) {
            return $this->catalog;
        }

        $raw = @file_get_contents($this->path);

        if ($raw === false) {
            throw new RuntimeException("Catalogue introuvable : {$this->path}.");
        }

        try {
            /** @var array{notice?: string, products?: list<Product>} $data */
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("JSON invalide dans {$this->path} : {$exception->getMessage()}", 0, $exception);
        }

        $products = [];

        foreach ($data['products'] ?? [] as $product) {
            $products[$product['slug']] = $product;
        }

        return $this->catalog = [
            'notice' => $data['notice'] ?? '',
            'products' => $products,
        ];
    }
}
