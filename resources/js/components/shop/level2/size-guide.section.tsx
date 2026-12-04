import { useId, useState } from 'react';
import { SectionBox } from '@/components/shop/everyday/section-box';
import type { SectionProps } from '@/components/shop/sections/types';

type ShoeSize = { label: string; min: number; max: number };
type HeightSize = { label: string; minCm: number; maxCm: number };

type SizeGuideData =
    | { kind: 'shoe'; sizes: ShoeSize[]; advice: string }
    | { kind: 'height'; sizes: HeightSize[]; advice: string };

type WeightData = { sizes: Array<{ size: string; kg: number }> };

const kg = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });

const inputClass =
    'w-28 rounded-sm border-[3px] border-ink bg-cream px-2 py-1 text-lg tabular-nums focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink';

/** Pointure ⇒ lot de chaussettes ; entre deux plages, la taille au-dessus. */
function shoeResult(sizes: ShoeSize[], value: number): string | null {
    const size = sizes.find(
        (item) => value >= item.min && value < item.max + 1,
    );

    if (size) {
        return `Prenez le ${size.label}.`;
    }

    if (value < sizes[0].min) {
        return `Le plus petit lot est le ${sizes[0].label}.`;
    }

    return `Le plus grand lot est le ${sizes[sizes.length - 1].label}.`;
}

/** Taille en cm ⇒ cadre ; à la frontière entre deux tailles, la plus petite (conseil Decathlon). */
function heightResult(
    sizes: HeightSize[],
    value: number,
): { label: string; text: string } | null {
    if (value < sizes[0].minCm || value > sizes[sizes.length - 1].maxCm) {
        return {
            label: '',
            text: `Ce cadre va de ${sizes[0].minCm} à ${sizes[sizes.length - 1].maxCm} cm : demandez conseil en atelier.`,
        };
    }

    const size = sizes.find(
        (item) => value >= item.minCm && value <= item.maxCm,
    );

    return size
        ? {
              label: size.label,
              text: `Taille ${size.label} (${size.minCm}–${size.maxCm} cm).`,
          }
        : null;
}

/** Guide des tailles : pointure pour les chaussettes, taille en cm pour le vélo. */
export default function SizeGuideSection({
    product,
    data,
}: SectionProps<SizeGuideData>) {
    const uid = useId();
    const [value, setValue] = useState('');
    const number = Number(value.replace(',', '.'));
    const valid = value !== '' && Number.isFinite(number) && number > 0;

    if (data.kind === 'shoe') {
        return (
            <SectionBox id={`${uid}-titre`} title="Quelle taille de lot ?">
                <label className="flex flex-wrap items-center gap-3">
                    <span>Votre pointure</span>
                    <input
                        type="number"
                        inputMode="numeric"
                        min={30}
                        max={52}
                        value={value}
                        onChange={(event) => {
                            setValue(event.target.value);
                        }}
                        className={inputClass}
                    />
                </label>
                <p className="mt-2 min-h-6 font-semibold" aria-live="polite">
                    {valid ? shoeResult(data.sizes, number) : null}
                </p>
                <p className="mt-1 text-sm">
                    Lots : {data.sizes.map((size) => size.label).join(' · ')}.{' '}
                    {data.advice}
                </p>
            </SectionBox>
        );
    }

    const result = valid ? heightResult(data.sizes, number) : null;
    const weight = (
        product.data['weight-by-size'] as WeightData | undefined
    )?.sizes.find((item) => item.size === result?.label);

    return (
        <SectionBox id={`${uid}-titre`} title="Quelle taille de cadre ?">
            <label className="flex flex-wrap items-center gap-3">
                <span>Votre taille (cm)</span>
                <input
                    type="number"
                    inputMode="numeric"
                    min={140}
                    max={210}
                    value={value}
                    onChange={(event) => {
                        setValue(event.target.value);
                    }}
                    className={inputClass}
                />
            </label>
            <p className="mt-2 min-h-6 font-semibold" aria-live="polite">
                {result ? result.text : null}
                {weight
                    ? ` Le vélo pèse ${kg.format(weight.kg)} kg dans cette taille.`
                    : null}
            </p>
            <table className="mt-3 w-full border-collapse text-sm">
                <caption className="sr-only">
                    Plages de taille du cycliste par taille de cadre
                </caption>
                <thead>
                    <tr className="border-b-2 border-ink text-left">
                        <th scope="col" className="py-1">
                            Cadre
                        </th>
                        <th scope="col" className="py-1">
                            Votre taille
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {data.sizes.map((size) => (
                        <tr
                            key={size.label}
                            className={
                                result?.label === size.label
                                    ? 'bg-era-plaque font-semibold text-era-plaque-text'
                                    : ''
                            }
                        >
                            <th scope="row" className="py-1 text-left">
                                {size.label}
                            </th>
                            <td className="py-1 tabular-nums">
                                {size.minCm}–{size.maxCm} cm
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
            <p className="mt-2 text-sm">{data.advice}</p>
        </SectionBox>
    );
}
