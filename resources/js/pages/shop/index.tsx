import { Head, Link } from '@inertiajs/react';
import { formatPrice } from '@/components/shop/sections/types';
import type { ShopProduct } from '@/components/shop/sections/types';
import { show as shopShow } from '@/routes/shop';

type ShelfProduct = Pick<
    ShopProduct,
    | 'slug'
    | 'source'
    | 'profile'
    | 'era'
    | 'title'
    | 'brand'
    | 'tagline'
    | 'price'
    | 'image'
> & { year: number };

type ShopIndexProps = {
    products: ShelfProduct[];
    notice: string;
};

const SHELVES: Array<{
    source: ShelfProduct['source'];
    title: string;
    intro: string;
}> = [
    {
        source: 'decathlon',
        title: 'Rayon sport',
        intro: 'Deux vrais articles Decathlon, avec leurs vraies données. La fiche des chaussettes tient en une colonne ; celle du vélo ressemble à un plan d’atelier.',
    },
    {
        source: 'musee',
        title: 'Répliques du musée',
        intro: 'Des souvenirs des salles, chacun au style de son époque. Le dernier vient d’une année qui n’a pas encore eu lieu.',
    },
];

function ShelfItem({ product }: { product: ShelfProduct }) {
    return (
        <li data-era={product.era} className="flex w-full flex-col sm:w-64">
            <Link
                href={shopShow(product.slug).url}
                className="group flex flex-1 flex-col items-center gap-2 px-2 pt-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >
                <img
                    src={product.image}
                    alt=""
                    width={160}
                    height={160}
                    loading="lazy"
                    decoding="async"
                    className="h-36 w-auto motion-safe:transition-transform motion-safe:group-hover:-translate-y-1"
                />
                <span className="w-full rounded-sm border-[3px] border-ink bg-era-plaque px-3 py-2 text-era-plaque-text shadow-[3px_3px_0_var(--ink)]">
                    <span className="block font-semibold underline decoration-2 underline-offset-2">
                        {product.title}
                    </span>
                    <span className="block text-sm">{product.tagline}</span>
                    <span className="mt-1 block font-semibold tabular-nums">
                        {formatPrice(product.price.amount)}
                        <span className="font-normal">
                            {' '}
                            · {product.brand} · {product.year}
                        </span>
                    </span>
                </span>
            </Link>
        </li>
    );
}

/**
 * Vitrine de la boutique (SHP-01) : deux étagères posées dans la pièce,
 * pas une grille de cartes (design.md § 10.1).
 */
export default function ShopIndex({ products, notice }: ShopIndexProps) {
    return (
        <>
            <Head title="Boutique du musée" />
            <div className="relative z-10 mx-auto max-w-4xl px-3 pt-32 pb-40 text-ink sm:pt-36">
                <section className="rounded-md border-[3px] border-ink bg-cream p-5 shadow-[4px_4px_0_var(--ink)] sm:p-6">
                    <h1 className="text-3xl font-semibold">
                        Boutique du musée
                    </h1>
                    <p className="mt-2 max-w-prose">
                        Chaque article a sa propre fiche : elle change de mise
                        en page, de discours et d’outils selon ce qu’on regarde.{' '}
                        {notice}
                    </p>
                </section>

                {SHELVES.map((shelf) => {
                    const items = products.filter(
                        (product) => product.source === shelf.source,
                    );

                    if (items.length === 0) {
                        return null;
                    }

                    return (
                        <section
                            key={shelf.source}
                            aria-labelledby={`etagere-${shelf.source}`}
                            className="mt-8"
                        >
                            <div className="rounded-sm bg-cream px-4 py-2">
                                <h2
                                    id={`etagere-${shelf.source}`}
                                    className="text-2xl font-semibold"
                                >
                                    {shelf.title}
                                </h2>
                                <p className="text-sm">{shelf.intro}</p>
                            </div>
                            <ul className="mt-3 flex flex-wrap items-end justify-center gap-6 border-b-[10px] border-ink px-2 pb-1">
                                {items.map((product) => (
                                    <ShelfItem
                                        key={product.slug}
                                        product={product}
                                    />
                                ))}
                            </ul>
                        </section>
                    );
                })}
            </div>
        </>
    );
}
