import { useId } from 'react';
import { formatPrice } from '@/components/shop/sections/types';
import type { SectionProps } from '@/components/shop/sections/types';
import { plate, useFrameSize } from './size-store';

type StockData = {
    sizes: {
        size: string;
        sku: string;
        available: boolean;
        storesCount: number;
    }[];
    note: string;
};

const dateFormat = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

function stockLabel(storesCount: number): string {
    if (storesCount === 0) {
        return 'aucun magasin';
    }

    return `${storesCount} magasin${storesCount > 1 ? 's' : ''}`;
}

/** Stock par taille (SKU) et prix barré : la fiche d'un vélo, pas d'un panier. */
export default function StockBySizeSection({
    product,
    data,
}: SectionProps<StockData>) {
    const titleId = useId();
    const [size] = useFrameSize();
    const { price } = product;

    return (
        <section
            aria-labelledby={titleId}
            className={`grid gap-3 p-4 ${plate}`}
        >
            <h2 id={titleId} className="text-xl font-semibold">
                Stock par taille
            </h2>
            <p className="flex flex-wrap items-baseline gap-x-3 tabular-nums">
                {price.previous && (
                    <s>
                        <span className="sr-only">Prix précédent : </span>
                        {formatPrice(price.previous)}
                    </s>
                )}
                <strong className="text-lg">
                    <span className="sr-only">Prix affiché : </span>
                    {formatPrice(price.amount)}
                </strong>
                {price.discountRate && <span>−{price.discountRate} %</span>}
                {price.until && (
                    <span className="text-sm">
                        jusqu'au {dateFormat.format(new Date(price.until))}
                    </span>
                )}
            </p>
            <div className="overflow-x-auto">
                <table className="w-full border-collapse text-left text-sm tabular-nums">
                    <caption className="sr-only">
                        Disponibilité par taille
                    </caption>
                    <thead>
                        <tr className="border-b-[3px] border-ink">
                            <th scope="col" className="py-1 pr-3">
                                Taille
                            </th>
                            <th scope="col" className="py-1 pr-3">
                                Réf.
                            </th>
                            <th scope="col" className="py-1">
                                En stock dans
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {data.sizes.map((row) => (
                            <tr
                                key={row.sku}
                                className={`border-b-2 border-dashed border-ink ${row.size === size ? 'bg-era-accent' : ''}`}
                                aria-current={
                                    row.size === size ? 'true' : undefined
                                }
                            >
                                <th
                                    scope="row"
                                    className="py-1 pr-3 font-semibold"
                                >
                                    {row.size}
                                </th>
                                <td className="py-1 pr-3">{row.sku}</td>
                                <td className="py-1">
                                    {row.available
                                        ? stockLabel(row.storesCount)
                                        : 'épuisé'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p className="text-sm">
                {data.note} Rien n'est vendu ici : les prix sont affichés pour
                information.
            </p>
        </section>
    );
}
