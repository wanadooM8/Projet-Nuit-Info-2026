<?php

namespace App\Terminal\Screens;

use App\Shop\Catalog;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\BigDigits;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Sticker;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La fiche caméléon en terminal (`/boutique/{slug}`, SPEC.md § 9.9) : la mise en page change avec le
 * `profile` du produit — grande étiquette de prix (`everyday`), fiche technique (`technical`),
 * certificat numéroté (`collector`), mise en garde de Kairo (`futuristic`) — puis ses sections dans
 * l'ordre du catalogue, aux couleurs de son époque. Prix indicatifs : rien n'est vendu.
 *
 * @phpstan-import-type Product from Catalog
 */
final class ShopShowScreen implements Screen
{
    private const MARGIN = '    ';

    private const TEXT_WIDTH = Canvas::WIDTH - 8;

    /** Sections déjà montrées par le bloc du profil. */
    private const SHOWN_BY_PROFILE = ['certificate', 'future-specs'];

    /** Longueur maximale d'une barre de l'empreinte carbone. */
    private const BAR_WIDTH = 30;

    public function __construct(private readonly Catalog $catalog) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $product = $this->catalog->find((string) $request->route('slug'));

        if ($product === null) {
            return $canvas->render(['', ' Objet introuvable dans la boutique.', '']);
        }

        $era = $product['era'];
        $year = $this->catalog->yearOf($product);
        $profile = ShopIndexScreen::PROFILE_LABELS[$product['profile']] ?? $product['profile'];

        $lines = [
            ...Band::plain($canvas, 'BOUTIQUE · '.mb_strtoupper($profile), "{$year} · époque {$era}", "era{$era}", "era{$era}-on"),
            '',
            ' '.$canvas->bold($canvas->fit($product['title'], Canvas::WIDTH - 2)),
            ' '.$canvas->style($product['brand'], 'dim'),
            ...$canvas->wrap($product['tagline'], Canvas::WIDTH - 2, ' '),
            '',
            ...$this->profileBlock($canvas, $product),
            '',
            ...$canvas->wrap($product['texts']['beginner'], self::TEXT_WIDTH, self::MARGIN),
        ];

        foreach ($product['sections'] as $section) {
            if (in_array($section, self::SHOWN_BY_PROFILE, true)) {
                continue;
            }

            $block = $this->section($canvas, $section, self::map($product['data'][$section] ?? null), $product);

            if ($block !== []) {
                $lines = [...$lines, '', $this->heading($canvas, $section, $era), ...$block];
            }
        }

        return $canvas->render([
            ...$lines,
            '',
            ...array_map(
                static fn (string $line): string => $canvas->style($line, 'dim'),
                $canvas->wrap($this->catalog->notice(), Canvas::WIDTH - 2, ' '),
            ),
            $canvas->style(' Boutique · '.$product['title'], 'dim'),
            ...CommandList::render($canvas, $this->commands($product)),
            '',
        ]);
    }

    /**
     * Le bloc qui fait du produit un caméléon : il change avec le `profile`.
     *
     * @param  Product  $product
     * @return list<string>
     */
    private function profileBlock(Canvas $canvas, array $product): array
    {
        $era = $product['era'];
        $data = $product['data'];

        return match ($product['profile']) {
            'everyday' => $this->priceTag($canvas, $product),
            'technical' => [...$this->priceLines($canvas, $product), '', ...$this->specSheet($canvas, $product)],
            'collector' => [...$this->priceLines($canvas, $product), '', ...$this->certificate($canvas, self::map($data['certificate'] ?? null))],
            'futuristic' => [
                ...$this->priceLines($canvas, $product),
                '',
                ...$this->keyValues($canvas, array_map(
                    static fn (array $spec): array => [self::text($spec['label'] ?? ''), self::text($spec['value'] ?? '')],
                    self::rows(self::map($data['future-specs'] ?? null)['specs'] ?? null),
                ), 'fg:era'.$era.'-accent2'),
                '',
                ...Kairo::says($canvas, self::text(self::map($data['future-specs'] ?? null)['kairo'] ?? '') ?: 'Achetez maintenant, regrettez en 2046.', 4),
            ],
            default => $this->priceLines($canvas, $product),
        };
    }

    /**
     * Grande étiquette de prix (fiches du quotidien) : le prix en grands chiffres, le prix unitaire à côté.
     *
     * @param  Product  $product
     * @return list<string>
     */
    private function priceTag(Canvas $canvas, array $product): array
    {
        $amount = $product['price']['amount'] ?? null;

        if ($canvas->simple || (! is_int($amount) && ! is_float($amount))) {
            return $this->priceLines($canvas, $product);
        }

        $era = $product['era'];
        $digits = BigDigits::render($canvas, str_replace('.', '·', number_format((float) $amount, 2, '.', '')), "bold fg:era{$era}-on bg:era{$era}", 1);
        $unit = ShopIndexScreen::formatPrice($product['price'], 'perUnit');
        $side = [
            $canvas->bold('€').'  le lot',
            $unit === '' ? '' : $unit.' '.self::text($product['price']['unitLabel'] ?? ''),
            $canvas->style('prix indicatif', 'dim'),
        ];
        $lines = [];

        foreach ($digits as $row => $digitLine) {
            $lines[] = self::MARGIN.$digitLine.'  '.($side[$row] ?? '');
        }

        return $lines;
    }

    /**
     * « 1 149,99 € au lieu de 1 349,99 € · -14 % jusqu'au 2026-12-05 », puis la note éventuelle.
     *
     * @param  Product  $product
     * @return list<string>
     */
    private function priceLines(Canvas $canvas, array $product): array
    {
        $price = $product['price'];
        $line = $canvas->bold(ShopIndexScreen::formatPrice($price));
        $previous = ShopIndexScreen::formatPrice($price, 'previous');

        if ($previous !== '') {
            $line .= $canvas->style(' au lieu de '.$previous, 'dim');
        }

        if (is_int($price['discountRate'] ?? null)) {
            $line .= ' · '.$canvas->style('-'.$price['discountRate'].' %', 'bold fg:love')
                .(is_string($price['until'] ?? null) ? ' jusqu\'au '.$price['until'] : '');
        }

        $indicative = $canvas->style('(prix indicatif)', 'dim');
        $lines = Canvas::width(self::MARGIN.$line.'  '.$indicative) <= Canvas::WIDTH
            ? [self::MARGIN.$line.'  '.$indicative]
            : [self::MARGIN.$line, self::MARGIN.$indicative];

        if (is_string($price['note'] ?? null)) {
            $lines[] = self::MARGIN.$canvas->style($price['note'], 'italic');
        }

        return $lines;
    }

    /**
     * Fiche technique (vélo) : cadre, fourche, pneus, pression, charge, dans un cadre.
     *
     * @param  Product  $product
     * @return list<string>
     */
    private function specSheet(Canvas $canvas, array $product): array
    {
        $geometry = self::map($product['data']['geometry'] ?? null);
        $terrain = self::map($product['data']['terrain'] ?? null);
        $pressure = self::map($terrain['pressureBar'] ?? null);

        $rows = array_values(array_filter([
            ['Cadre', self::text($geometry['frame'] ?? '')],
            ['Fourche', self::text($geometry['fork'] ?? '')],
            ['Poids du cadre', is_int($geometry['frameWeightG'] ?? null) ? $geometry['frameWeightG'].' g' : ''],
            ['Pneus', self::text($terrain['tire'] ?? '')],
            ['Largeur max.', is_int($geometry['maxTireMm'] ?? null) ? $geometry['maxTireMm'].' mm' : ''],
            ['Pression', isset($pressure['min'], $pressure['max']) ? self::decimal($pressure['min']).' à '.self::decimal($pressure['max']).' bar' : ''],
            ['Charge max.', is_int($terrain['maxLoadKg'] ?? null) ? $terrain['maxLoadKg'].' kg (cycliste et bagages)' : ''],
        ], static fn (array $row): bool => $row[1] !== ''));

        return array_map(
            static fn (string $line): string => self::MARGIN.$line,
            $canvas->boxLines($this->keyValues($canvas, $rows, 'bold', ''), 'Fiche technique', self::TEXT_WIDTH),
        );
    }

    /**
     * Certificat numéroté (souvenirs du musée), en sticker.
     *
     * @param  array<string, mixed>  $certificate
     * @return list<string>
     */
    private function certificate(Canvas $canvas, array $certificate): array
    {
        if ($certificate === []) {
            return [];
        }

        $number = self::text($certificate['number'] ?? '?');
        $total = self::text($certificate['total'] ?? '?');

        return array_map(
            static fn (string $line): string => self::MARGIN.$line,
            Sticker::text($canvas, [
                'Série '.self::text($certificate['series'] ?? '').' · exemplaire n° '.$number.' sur '.$total,
                'Signé : '.self::text($certificate['signedBy'] ?? 'Kairo'),
                self::text($certificate['note'] ?? ''),
            ], 'Certificat d\'authenticité', 60),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Product  $product
     * @return list<string>
     */
    private function section(Canvas $canvas, string $section, array $data, array $product): array
    {
        return match ($section) {
            'lots' => $this->lots($canvas, $data),
            'reinforced-zones' => $this->bullets($canvas, array_map(
                static fn (array $zone): string => self::text($zone['label'] ?? '').' : '.self::text($zone['detail'] ?? ''),
                self::rows($data['zones'] ?? null),
            )),
            'size-guide' => $this->sizeGuide($canvas, $data),
            'care' => $this->bullets($canvas, [...self::texts($data['advice'] ?? null), ...self::texts($data['symbols'] ?? null)]),
            'climate' => $this->climate($canvas, $data),
            'second-life', 'maintenance' => $this->bullets($canvas, self::texts($data['tips'] ?? null)),
            'accessories' => $this->bullets($canvas, array_map(
                static fn (array $item): string => self::text($item['label'] ?? '').' : '.self::text($item['why'] ?? ''),
                self::rows($data['items'] ?? null),
            )),
            'geometry' => $this->geometry($canvas, $data),
            'components' => $this->bullets($canvas, array_map(
                static fn (array $group): string => self::text($group['title'] ?? ''),
                self::rows($data['groups'] ?? null),
            )),
            'terrain' => $this->bullets($canvas, array_values(array_filter([
                'Terrains : '.implode(', ', self::texts($data['surfaces'] ?? null)),
                self::text($data['usageRestriction'] ?? ''),
            ], static fn (string $line): bool => $line !== '' && $line !== 'Terrains : '))),
            'weight-by-size' => $this->inline($canvas, array_map(
                static fn (array $size): string => self::text($size['size'] ?? '').' '.str_replace('.', ',', self::text($size['kg'] ?? '')).' kg',
                self::rows($data['sizes'] ?? null),
            )),
            'stock-by-size' => $this->inline($canvas, array_map(
                static fn (array $size): string => self::text($size['size'] ?? '').' '.(($size['available'] ?? false) === true ? '●' : '○')
                    .' '.self::text($size['storesCount'] ?? 0).' mag.',
                self::rows($data['sizes'] ?? null),
            )),
            'workshop' => $this->keyValues($canvas, array_map(
                static fn (array $guarantee): array => ['Garantie '.mb_strtolower(self::text($guarantee['part'] ?? '')), self::text($guarantee['duration'] ?? '')],
                self::rows($data['guarantee'] ?? null),
            )),
            'provenance' => $this->provenance($canvas, $data),
            'reviews' => $this->reviews($canvas, $data, $product),
            default => [],
        };
    }

    private function heading(Canvas $canvas, string $section, int $era): string
    {
        $titles = [
            'lots' => 'Couleurs et tailles', 'reinforced-zones' => 'Zones renforcées', 'size-guide' => 'Guide des tailles',
            'care' => 'Entretien', 'climate' => 'Empreinte carbone', 'second-life' => 'Seconde vie',
            'accessories' => 'Avec cet objet', 'geometry' => 'Géométrie par taille', 'components' => 'Équipement',
            'terrain' => 'Terrains', 'weight-by-size' => 'Poids par taille', 'stock-by-size' => 'Stock par taille',
            'workshop' => 'Atelier', 'provenance' => 'Provenance', 'reviews' => 'Avis',
        ];

        return ' '.$canvas->style(' '.($titles[$section] ?? $section).' ', "bold fg:era{$era}-on bg:era{$era}");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function lots(Canvas $canvas, array $data): array
    {
        $variants = self::rows($data['variants'] ?? null);
        $sizes = [];

        foreach ($variants as $variant) {
            foreach (self::rows($variant['skus'] ?? null) as $sku) {
                $sizes[self::text($sku['size'] ?? '')] = true;
            }
        }

        $rows = [];

        foreach ($variants as $variant) {
            $available = [];

            foreach (self::rows($variant['skus'] ?? null) as $sku) {
                $available[self::text($sku['size'] ?? '')] = ($sku['available'] ?? false) === true ? '● dispo' : '○ épuisé';
            }

            $rows[] = [
                self::text($variant['color'] ?? ''),
                ShopIndexScreen::formatPrice($variant, 'price'),
                ...array_map(static fn (string $size): string => $available[$size] ?? '', array_keys($sizes)),
            ];
        }

        $lines = array_map(
            static fn (string $line): string => self::MARGIN.$line,
            $canvas->table(['Couleur', 'Prix', ...array_keys($sizes)], $rows, self::TEXT_WIDTH),
        );

        if (is_string($data['composition'] ?? null)) {
            $lines = [...$lines, ...array_map(
                static fn (string $line): string => $canvas->style($line, 'dim'),
                $canvas->wrap($data['composition'], self::TEXT_WIDTH, self::MARGIN),
            )];
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function sizeGuide(Canvas $canvas, array $data): array
    {
        $sizes = self::rows($data['sizes'] ?? null);
        $labels = ($data['kind'] ?? null) === 'height'
            ? array_map(static fn (array $size): string => self::text($size['label'] ?? '').' '.self::text($size['minCm'] ?? '').'–'.self::text($size['maxCm'] ?? '').' cm', $sizes)
            : array_map(static fn (array $size): string => 'pointure '.self::text($size['label'] ?? ''), $sizes);

        return [
            ...$this->inline($canvas, $labels),
            ...$canvas->wrap(self::text($data['advice'] ?? ''), self::TEXT_WIDTH, self::MARGIN),
        ];
    }

    /**
     * Empreinte carbone : une barre par étape, proportionnelle au total.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function climate(Canvas $canvas, array $data): array
    {
        $total = (float) self::text($data['total'] ?? 0);
        $unit = self::text($data['unit'] ?? 'kg CO2e');
        $lines = [self::MARGIN.$canvas->bold('Total : '.str_replace('.', ',', self::text($data['total'] ?? '')).' '.$unit)];

        foreach (self::rows($data['breakdown'] ?? null) as $step) {
            $value = (float) self::text($step['value'] ?? 0);
            $bar = $total > 0 ? str_repeat('▬', (int) round(self::BAR_WIDTH * $value / $total)) : '';
            $lines[] = self::MARGIN.$canvas->pad(self::text($step['label'] ?? ''), 22)
                .$canvas->pad(str_replace('.', ',', (string) $value), 7).$bar;
        }

        return [...$lines, ...array_map(
            static fn (string $line): string => $canvas->style($line, 'dim'),
            $canvas->wrap(self::text($data['note'] ?? ''), self::TEXT_WIDTH, self::MARGIN),
        )];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function geometry(Canvas $canvas, array $data): array
    {
        $rows = array_map(static fn (array $size): array => [
            self::text($size['size'] ?? ''),
            self::decimal($size['handlebarMm'] ?? ''),
            self::decimal($size['stemMm'] ?? ''),
            self::decimal($size['crankMm'] ?? ''),
            self::decimal($size['seatpostMm'] ?? ''),
        ], self::rows($data['bySize'] ?? null));

        return array_map(
            static fn (string $line): string => self::MARGIN.$line,
            $canvas->table(['Taille', 'Cintre mm', 'Potence mm', 'Manivelle mm', 'Tige mm'], $rows, self::TEXT_WIDTH),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function provenance(Canvas $canvas, array $data): array
    {
        $year = self::text($data['year'] ?? '');

        return [
            self::MARGIN.$canvas->bold('Salle '.$year).' · '.self::text($data['place'] ?? ''),
            ...$canvas->wrap('« '.self::text($data['excerpt'] ?? '').' »', self::TEXT_WIDTH, self::MARGIN),
        ];
    }

    /**
     * Note réelle (Decathlon) puis avis d'exemple, signalés comme tels (SPEC.md § 9.9).
     *
     * @param  array<string, mixed>  $data
     * @param  Product  $product
     * @return list<string>
     */
    private function reviews(Canvas $canvas, array $data, array $product): array
    {
        $lines = [];

        if (isset($data['rating'], $data['count'])) {
            $lines[] = self::MARGIN.$canvas->style('♥', 'bold fg:love').' '.$canvas->bold(str_replace('.', ',', self::text($data['rating'])).'/5')
                .' sur '.number_format((int) self::text($data['count']), 0, ',', ' ').' avis Decathlon';
        }

        foreach ($product['reviews'] as $review) {
            $rating = (int) self::text($review['rating'] ?? 0);
            $lines = [
                ...$lines,
                ...$canvas->wrap('« '.self::text($review['text'] ?? '').' »', self::TEXT_WIDTH, self::MARGIN),
                self::MARGIN.'  '.$canvas->style(str_repeat('♥', $rating).str_repeat('·', max(0, 5 - $rating)), 'fg:love')
                    .' '.$canvas->style(self::text($review['author'] ?? 'Avis d\'exemple'), 'dim'),
            ];
        }

        return $lines;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $rows
     * @return list<string>
     */
    private function keyValues(Canvas $canvas, array $rows, string $keyStyle = 'bold', string $margin = self::MARGIN): array
    {
        $keyWidth = max(array_map(static fn (array $row): int => Canvas::width($row[0]), $rows ?: [['', '']])) + 2;
        $lines = [];

        foreach ($rows as [$key, $value]) {
            $wrapped = $canvas->wrap($value, max(10, self::TEXT_WIDTH - 4 - $keyWidth));

            if ($canvas->simple) {
                $lines = [...$lines, ...$canvas->wrap($key.' : '.$value, self::TEXT_WIDTH)];

                continue;
            }

            foreach ($wrapped as $index => $valueLine) {
                $label = $index === 0 ? $canvas->style($canvas->pad($key, $keyWidth), $keyStyle) : str_repeat(' ', $keyWidth);
                $lines[] = $margin.$label.$valueLine;
            }
        }

        return $lines;
    }

    /**
     * @param  list<string>  $items
     * @return list<string>
     */
    private function bullets(Canvas $canvas, array $items): array
    {
        $lines = [];

        foreach ($items as $item) {
            foreach ($canvas->wrap($item, self::TEXT_WIDTH - 2) as $index => $line) {
                $lines[] = self::MARGIN.($index === 0 ? '• ' : '  ').$line;
            }
        }

        return $lines;
    }

    /**
     * @param  list<string>  $items
     * @return list<string>
     */
    private function inline(Canvas $canvas, array $items): array
    {
        return $items === [] ? [] : $canvas->wrap(implode(' · ', $items), self::TEXT_WIDTH, self::MARGIN);
    }

    /**
     * @param  Product  $product
     * @return array<string, string>
     */
    private function commands(array $product): array
    {
        $commands = ['La boutique' => Commands::curl(['method' => 'GET', 'path' => '/boutique'])];

        foreach ($product['related'] as $target) {
            if (str_starts_with($target, '/annee/')) {
                $commands['Salle '.substr($target, 7)] = Commands::curl(['method' => 'GET', 'path' => $target]);

                continue;
            }

            if ($this->catalog->find($target) !== null) {
                $commands['Voir aussi'] = Commands::curl(['method' => 'GET', 'path' => '/boutique/'.$target]);
            }
        }

        return $commands;
    }

    /**
     * @return array<string, mixed>
     */
    private static function map(mixed $value): array
    {
        /** @var array<string, mixed> */
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(mixed $value): array
    {
        /** @var list<array<string, mixed>> */
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $value): array
    {
        return is_array($value) ? array_values(array_map(self::text(...), array_filter($value, 'is_scalar'))) : [];
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Nombre à la française : « 172,5 », « 2,5 ».
     */
    private static function decimal(mixed $value): string
    {
        return str_replace('.', ',', self::text($value));
    }
}
