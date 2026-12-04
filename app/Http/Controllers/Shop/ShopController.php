<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Shop\Catalog;
use Inertia\Response;

/**
 * La boutique caméléon du musée (SPEC.md § 9.9) : la vitrine et la fiche produit
 * dont la mise en page et les sections changent selon le `profile` de l'article.
 */
class ShopController extends Controller
{
    public function __construct(private readonly Catalog $catalog) {}

    public function index(): Response
    {
        return inertia('shop/index', [
            'notice' => $this->catalog->notice(),
            'products' => array_map(
                fn (array $product): array => [
                    'slug' => $product['slug'],
                    'source' => $product['source'],
                    'profile' => $product['profile'],
                    'era' => $product['era'],
                    'title' => $product['title'],
                    'brand' => $product['brand'],
                    'tagline' => $product['tagline'],
                    'price' => $product['price'],
                    'year' => $this->catalog->yearOf($product),
                    'image' => $this->catalog->imageOf($product),
                ],
                $this->catalog->all(),
            ),
        ]);
    }

    public function show(string $slug): Response
    {
        $product = $this->catalog->find($slug);

        abort_if($product === null, 404);

        $related = [];

        foreach ($product['related'] as $target) {
            $other = $this->catalog->find($target);
            $related[] = $other === null
                ? ['href' => $target, 'title' => null, 'slug' => null]
                : ['href' => null, 'title' => $other['title'], 'slug' => $other['slug']];
        }

        return inertia('shop/show', [
            'product' => [...$product, 'image' => $this->catalog->imageOf($product)],
            'related' => $related,
            'notice' => $this->catalog->notice(),
            'currentYear' => $this->catalog->yearOf($product),
        ]);
    }
}
