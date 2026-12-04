import { useId } from 'react';
import { formatNumber, plate, useFrameSize } from './size-store';
import type { SectionProps } from '@/components/shop/sections/types';

type WeightData = {
    unit: string;
    sizes: { size: string; kg: number }[];
    maxLoadKg: number;
};

/** Poids par taille : barres à l'échelle à partir de 10 kg, la taille choisie en encre pleine. */
export default function WeightBySizeSection({
    data,
}: SectionProps<WeightData>) {
    const titleId = useId();
    const [size] = useFrameSize();
    const floorKg = 10;
    const heaviest = Math.max(...data.sizes.map((row) => row.kg));

    return (
        <section
            aria-labelledby={titleId}
            className={`grid gap-3 p-4 ${plate}`}
        >
            <h2 id={titleId} className="text-xl font-semibold">
                Poids par taille
            </h2>
            <ul className="grid gap-1 tabular-nums">
                {data.sizes.map((row) => {
                    const share = (row.kg - floorKg) / (heaviest - floorKg);
                    const isCurrent = row.size === size;

                    return (
                        <li
                            key={row.size}
                            className="grid grid-cols-[3rem_1fr_5rem] items-center gap-2"
                        >
                            <span
                                className={
                                    isCurrent ? 'font-semibold' : undefined
                                }
                            >
                                {row.size}
                            </span>
                            <span
                                aria-hidden="true"
                                className={`h-4 border-2 border-ink ${isCurrent ? 'bg-ink' : 'bg-era-accent'}`}
                                style={{
                                    width: `${Math.max(8, share * 100)}%`,
                                }}
                            />
                            <span className="text-right">
                                {formatNumber(row.kg)} {data.unit}
                                {isCurrent && (
                                    <span className="sr-only">
                                        {' '}
                                        (taille choisie)
                                    </span>
                                )}
                            </span>
                        </li>
                    );
                })}
            </ul>
            <p className="text-sm">
                Échelle à partir de 10 kg. Charge maximale cycliste et bagages :{' '}
                {data.maxLoadKg} kg.
            </p>
        </section>
    );
}
