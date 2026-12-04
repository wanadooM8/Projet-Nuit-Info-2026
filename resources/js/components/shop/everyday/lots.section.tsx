import { useId, useState } from 'react';
import { formatPrice } from '@/components/shop/sections/types';
import type { SectionProps } from '@/components/shop/sections/types';
import { SectionBox } from './section-box';

type Sku = {
    sku: string;
    size: string;
    available: boolean;
    storesCount: number;
    weightKg: number;
};

type Variant = {
    modelId: string;
    label: string;
    color: string;
    hex: string;
    price: number;
    skus: Sku[];
};

type LotsData = {
    pairsPerLot: number;
    composition: string;
    variants: Variant[];
};

const LOT_COUNTS = [1, 2, 3];

const optionClass =
    'flex cursor-pointer items-center gap-2 rounded-sm border-2 border-ink px-3 py-1.5 has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink has-disabled:cursor-not-allowed has-disabled:border-dashed has-disabled:opacity-60';

/** Lots de 3 paires : nombre de lots, couleur, pointure ⇒ prix total et prix par paire. */
export default function LotsSection({ data }: SectionProps<LotsData>) {
    const uid = useId();
    const firstAvailable =
        data.variants.find((variant) =>
            variant.skus.some((sku) => sku.available),
        ) ?? data.variants[0];
    const [modelId, setModelId] = useState(firstAvailable.modelId);
    const [lots, setLots] = useState(1);
    const [size, setSize] = useState<string | null>(null);

    const variant =
        data.variants.find((item) => item.modelId === modelId) ??
        firstAvailable;
    const sku = variant.skus.find((item) => item.size === size);
    const pairs = lots * data.pairsPerLot;
    const total = variant.price * lots;

    return (
        <SectionBox id={`${uid}-titre`} title="Combien de paires ?">
            <div className="flex flex-col gap-4">
                <fieldset>
                    <legend className="font-semibold">Nombre de lots</legend>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {LOT_COUNTS.map((count) => (
                            <label key={count} className={optionClass}>
                                <input
                                    type="radio"
                                    name={`${uid}-lots`}
                                    checked={lots === count}
                                    onChange={() => {
                                        setLots(count);
                                    }}
                                    className="size-4 accent-ink"
                                />
                                {count} lot{count > 1 ? 's' : ''} ·{' '}
                                {count * data.pairsPerLot} paires
                            </label>
                        ))}
                    </div>
                </fieldset>

                <fieldset>
                    <legend className="font-semibold">Couleur</legend>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {data.variants.map((item) => {
                            const soldOut = !item.skus.some(
                                (entry) => entry.available,
                            );

                            return (
                                <label
                                    key={item.modelId}
                                    className={optionClass}
                                >
                                    <input
                                        type="radio"
                                        name={`${uid}-couleur`}
                                        checked={
                                            item.modelId === variant.modelId
                                        }
                                        disabled={soldOut}
                                        onChange={() => {
                                            setModelId(item.modelId);
                                            setSize(null);
                                        }}
                                        className="size-4 accent-ink"
                                    />
                                    <span
                                        aria-hidden="true"
                                        className="inline-block size-4 rounded-full border-2 border-ink"
                                        style={{ backgroundColor: item.hex }}
                                    />
                                    {item.color}
                                    {soldOut ? ' (épuisé)' : ''}
                                </label>
                            );
                        })}
                    </div>
                </fieldset>

                <fieldset>
                    <legend className="font-semibold">Pointure</legend>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {variant.skus.map((item) => (
                            <label key={item.sku} className={optionClass}>
                                <input
                                    type="radio"
                                    name={`${uid}-pointure`}
                                    checked={size === item.size}
                                    disabled={!item.available}
                                    onChange={() => {
                                        setSize(item.size);
                                    }}
                                    className="size-4 accent-ink"
                                />
                                {item.size}
                                {item.available ? '' : ' (indisponible)'}
                            </label>
                        ))}
                    </div>
                </fieldset>

                <p
                    className="rounded-sm border-[3px] border-ink bg-era-plaque px-4 py-2 text-era-plaque-text"
                    aria-live="polite"
                >
                    <span className="text-xl font-semibold tabular-nums">
                        {formatPrice(total)}
                    </span>{' '}
                    pour {pairs} paires, soit{' '}
                    <span className="tabular-nums">
                        {formatPrice(total / pairs)}
                    </span>{' '}
                    la paire.
                    {sku ? (
                        <span className="block text-sm">
                            Pointure {sku.size} : en stock dans{' '}
                            {sku.storesCount} magasin
                            {sku.storesCount > 1 ? 's' : ''} (relevé Decathlon).
                        </span>
                    ) : (
                        <span className="block text-sm">
                            Choisissez une pointure pour voir le stock.
                        </span>
                    )}
                </p>
            </div>
        </SectionBox>
    );
}
