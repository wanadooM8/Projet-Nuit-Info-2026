import { Link } from '@inertiajs/react';
import { useId, useState } from 'react';
import { SectionBox } from '@/components/shop/everyday/section-box';
import type { SectionProps } from '@/components/shop/sections/types';
import { choiceLabel, itemHref } from './links';
import type { EcosystemItem } from './links';

type AccessoriesData = { items: EcosystemItem[] };

type TerrainData = {
    tire: string;
    pressureBar: { min: number; max: number };
};

type Outing = {
    id: string;
    label: string;
    /** Clés des accessoires recommandés, dans l'ordre d'importance. */
    picks: string[];
};

/** Sorties proposées pour un produit technique : chacune change la liste. */
const OUTINGS: Outing[] = [
    {
        id: 'loop',
        label: 'Une boucle de deux heures',
        picks: ['tube', 'pump', 'socks'],
    },
    {
        id: 'bikepacking',
        label: 'Un week-end en bikepacking',
        picks: ['stickers', 'tube', 'pump'],
    },
    {
        id: 'mud',
        label: 'Des chemins boueux et des ronces',
        picks: ['tubeless', 'pump', 'socks'],
    },
];

const bar = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 });

/** Rattache un accessoire du catalogue à sa clé de recommandation. */
function keyOf(item: EcosystemItem): string | null {
    if (item.slug?.startsWith('chaussettes')) {
        return 'socks';
    }

    if (/tubeless/i.test(item.label)) {
        return 'tubeless';
    }

    if (/stickers/i.test(item.label)) {
        return 'stickers';
    }

    return null;
}

/** Accessoires génériques déduits des données réelles du pneu (catalog.json › terrain). */
function genericItems(
    terrain: TerrainData | undefined,
): Record<string, EcosystemItem> {
    if (!terrain) {
        return {};
    }

    const { min, max } = terrain.pressureBar;

    return {
        tube: {
            label: `Chambre à air de rechange au format du pneu (${terrain.tire.split(',')[0]})`,
            why: 'Le vélo est livré avec chambres à air : une de rechange dans la sacoche suffit pour rentrer.',
        },
        pump: {
            label: 'Pompe à manomètre',
            why: `Pour régler entre ${bar.format(min)} et ${bar.format(max)} bar selon le terrain : à la main, on se trompe vite.`,
        },
    };
}

function ItemLine({ item }: { item: EcosystemItem }) {
    const href = itemHref(item);

    return (
        <li className="border-b-2 border-dashed border-ink pb-2 last:border-b-0">
            {href ? (
                <Link
                    href={href}
                    className="font-semibold underline decoration-2 underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {item.label}
                </Link>
            ) : (
                <span className="font-semibold">{item.label}</span>
            )}
            <span className="block text-sm">{item.why}</span>
        </li>
    );
}

/**
 * Écosystème du produit : ce qui va avec, selon l'article et la sortie prévue.
 * Les salles du musée liées restent à part : on ne les « vend » pas.
 */
export default function AccessoriesSection({
    product,
    data,
}: SectionProps<AccessoriesData>) {
    const uid = useId();
    const [outingId, setOutingId] = useState(OUTINGS[0].id);
    const isTechnical = product.profile === 'technical';
    const rooms = data.items.filter((item) => item.href?.startsWith('/annee/'));
    const catalogItems = data.items.filter((item) => !rooms.includes(item));

    let picks: EcosystemItem[] = catalogItems;

    if (isTechnical) {
        const outing =
            OUTINGS.find((candidate) => candidate.id === outingId) ??
            OUTINGS[0];
        const byKey: Record<string, EcosystemItem> = {
            ...genericItems(product.data.terrain as TerrainData | undefined),
        };

        for (const item of catalogItems) {
            const key = keyOf(item);

            if (key) {
                byKey[key] = item;
            }
        }

        picks = outing.picks.flatMap((key) => (byKey[key] ? [byKey[key]] : []));
    }

    return (
        <SectionBox
            id={`${uid}-titre`}
            title={isTechnical ? 'À emporter pour la sortie' : 'Ce qui va avec'}
        >
            {isTechnical && (
                <fieldset className="mb-3">
                    <legend className="font-semibold">Vous prévoyez…</legend>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {OUTINGS.map((outing) => (
                            <label key={outing.id} className={choiceLabel}>
                                <input
                                    type="radio"
                                    name={`${uid}-sortie`}
                                    checked={outing.id === outingId}
                                    onChange={() => setOutingId(outing.id)}
                                    className="size-4 accent-ink"
                                />
                                {outing.label}
                            </label>
                        ))}
                    </div>
                </fieldset>
            )}

            <ul className="grid gap-2" aria-live="polite">
                {picks.map((item) => (
                    <ItemLine key={item.label} item={item} />
                ))}
            </ul>

            {rooms.length > 0 && (
                <div className="mt-4">
                    <h3 className="font-semibold">Dans le musée</h3>
                    <ul className="mt-1 grid gap-2">
                        {rooms.map((item) => (
                            <ItemLine key={item.label} item={item} />
                        ))}
                    </ul>
                </div>
            )}
        </SectionBox>
    );
}
