<?php

namespace App\Terminal\Screens;

use App\Shop\Catalog;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\CommandList;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La vitrine de la boutique en terminal (`/boutique`, SPEC.md § 9.9, design.md § 12) : un objet par
 * bloc, son époque en bandeau, sa marque, son genre de fiche et son prix (indicatif : rien n'est vendu).
 *
 * @phpstan-import-type Product from Catalog
 */
final class ShopIndexScreen implements Screen
{
    /**
     * Genre de fiche, selon le `profile` du produit (la fiche caméléon change de mise en page).
     *
     * @var array<string, string>
     */
    public const PROFILE_LABELS = [
        'everyday' => 'au quotidien',
        'technical' => 'fiche technique',
        'collector' => 'souvenir numéroté',
        'futuristic' => 'objet du futur',
    ];

    private const MARGIN = '    ';

    public function __construct(private readonly Catalog $catalog) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $products = $this->catalog->all();

        $lines = [
            ...Band::plain($canvas, 'LA BOUTIQUE DU MUSÉE', count($products).' objets · rien à payer', 'ink', 'cream'),
            '',
        ];

        foreach ($canvas->wrap($this->catalog->notice(), Canvas::WIDTH - 4, self::MARGIN) as $noticeLine) {
            $lines[] = $canvas->style($noticeLine, 'dim');
        }

        foreach ($products as $product) {
            $lines = [...$lines, '', ...$this->productLines($canvas, $product)];
        }

        $first = $products[0]['slug'] ?? 'chaussettes-rs-100-lot-de-3';

        return $canvas->render([
            ...$lines,
            '',
            $canvas->style(' Boutique · '.count($products).' fiches, une mise en page par genre d\'objet', 'dim'),
            ...CommandList::render($canvas, [
                'Une fiche' => Commands::curl(['method' => 'GET', 'path' => '/boutique/'.$first]),
                'Le plan' => Commands::curl(['method' => 'GET', 'path' => '/plan']),
                'L\'accueil' => Commands::curl(['method' => 'GET', 'path' => '/']),
            ]),
            '',
        ]);
    }

    /**
     * Prix lisible : « 3,79 € », « 1 149,99 € », « 24 € ».
     *
     * @param  array<string, mixed>  $price
     */
    public static function formatPrice(array $price, string $key = 'amount'): string
    {
        $amount = $price[$key] ?? null;

        if (! is_int($amount) && ! is_float($amount)) {
            return '';
        }

        $formatted = number_format((float) $amount, 2, ',', ' ');

        return (str_ends_with($formatted, ',00') ? substr($formatted, 0, -3) : $formatted).' €';
    }

    /**
     * @param  Product  $product
     * @return list<string>
     */
    private function productLines(Canvas $canvas, array $product): array
    {
        $era = $product['era'];
        $tag = $canvas->style(' '.$this->catalog->yearOf($product).' ', "bold fg:era{$era}-on bg:era{$era}");
        $price = $canvas->bold(self::formatPrice($product['price']));
        $titleWidth = Canvas::WIDTH - 1 - Canvas::width($tag) - 1 - Canvas::width($price) - 2;

        $lines = [
            ' '.$tag.' '.$canvas->pad($canvas->bold($canvas->fit($product['title'], $titleWidth)), $titleWidth).'  '.$price,
            self::MARGIN.$canvas->style($product['brand'].' · '.(self::PROFILE_LABELS[$product['profile']] ?? $product['profile']), 'dim'),
        ];

        foreach ($canvas->wrap($product['tagline'], Canvas::WIDTH - 4, self::MARGIN) as $taglineLine) {
            $lines[] = $taglineLine;
        }

        $lines[] = self::MARGIN.CommandList::command($canvas, Commands::curl(['method' => 'GET', 'path' => '/boutique/'.$product['slug']]));

        return $lines;
    }
}
