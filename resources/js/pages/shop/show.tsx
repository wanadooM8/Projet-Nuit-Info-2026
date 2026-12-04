import { Head, Link } from '@inertiajs/react';
import ShopA11y from '@/components/shop/a11y';
import { ProductHero } from '@/components/shop/sections/hero';
import { ProductSections } from '@/components/shop/sections';
import {
    ReaderProvider,
    useReader,
} from '@/components/shop/sections/reader-context';
import type {
    ShopProduct,
    ShopRelated,
} from '@/components/shop/sections/types';
import { year as museumYear } from '@/routes/museum';
import { index as shopIndex, show as shopShow } from '@/routes/shop';

type ShopShowProps = {
    product: ShopProduct;
    related: ShopRelated[];
    notice: string;
};

/** Largeur et grille propres au profil : la mise en page elle-même change d'un article à l'autre. */
const LAYOUTS: Record<ShopProduct['profile'], string> = {
    everyday: 'max-w-2xl',
    technical: 'max-w-5xl',
    collector: 'max-w-3xl',
    futuristic: 'max-w-3xl',
};

const BODIES: Record<ShopProduct['profile'], string> = {
    everyday: 'flex flex-col gap-4',
    technical: 'grid gap-4 md:grid-cols-2',
    collector: 'flex flex-col gap-4',
    futuristic: 'flex flex-col gap-4',
};

function relatedHref(item: ShopRelated): string {
    if (item.slug !== null) {
        return shopShow(item.slug).url;
    }

    const year = /^\/annee\/(\d{4})$/.exec(item.href)?.[1];

    return year ? museumYear(Number(year)).url : item.href;
}

function relatedLabel(item: ShopRelated): string {
    if (item.title !== null) {
        return item.title;
    }

    const year = /(\d{4})$/.exec(item.href)?.[1];

    return year ? `La salle ${year} du musée` : item.href;
}

function Sheet({ product, related, notice }: ShopShowProps) {
    const { calm } = useReader();

    return (
        <article
            data-era={product.era}
            data-profile={product.profile}
            data-calm={calm}
            className={`relative z-10 mx-auto flex flex-col gap-4 px-3 pt-32 pb-40 text-ink sm:pt-36 ${LAYOUTS[product.profile]}`}
        >
            <nav aria-label="Fil d'Ariane" className="text-sm">
                <Link
                    href={shopIndex().url}
                    className="rounded-sm bg-cream px-2 py-1 font-semibold underline decoration-2 underline-offset-2 focus-visible:outline-3 focus-visible:outline-ink"
                >
                    ← Boutique du musée
                </Link>
            </nav>

            <ProductHero product={product} />
            <ShopA11y />

            <div className={BODIES[product.profile]}>
                <ProductSections product={product} />
            </div>

            {related.length > 0 ? (
                <section
                    aria-labelledby="voir-aussi"
                    className="rounded-md border-[3px] border-ink bg-cream p-5 shadow-[4px_4px_0_var(--ink)]"
                >
                    <h2 id="voir-aussi" className="text-xl font-semibold">
                        Voir aussi
                    </h2>
                    <ul className="mt-2 flex flex-wrap gap-2">
                        {related.map((item) => (
                            <li key={relatedHref(item)}>
                                <Link
                                    href={relatedHref(item)}
                                    className="inline-block rounded-sm border-2 border-ink px-3 py-1 underline decoration-2 underline-offset-2 hover:bg-era-plaque/40 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >
                                    {relatedLabel(item)}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            ) : null}

            <footer className="rounded-sm bg-cream px-3 py-2 text-sm">
                <p>{notice}</p>
                {product.url ? (
                    <p className="mt-1">
                        Données produit :{' '}
                        <a
                            href={product.url}
                            rel="noopener noreferrer"
                            className="underline decoration-2 underline-offset-2"
                        >
                            fiche {product.brand} d'origine
                        </a>
                        .
                    </p>
                ) : null}
            </footer>
        </article>
    );
}

/**
 * Fiche produit caméléon (SHP-01) : l'en-tête, la largeur, la grille et la liste
 * des sections dépendent du `profile` ; le décor est celui de l'époque du produit.
 */
export default function ShopShow(props: ShopShowProps) {
    return (
        <>
            <Head title={props.product.title} />
            <ReaderProvider>
                <Sheet {...props} />
            </ReaderProvider>
        </>
    );
}
