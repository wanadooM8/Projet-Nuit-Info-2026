import { useId } from 'react';
import { SectionBox } from '@/components/shop/everyday/section-box';
import type { SectionProps } from '@/components/shop/sections/types';

type SecondLifeData = { tips: string[] };

type WorkshopData = {
    guarantee: { part: string; duration: string }[];
    maintenance: string[];
};

type ClimateData = {
    unit: string;
    breakdown: { id: string; label: string; value: number }[];
};

type LotsData = { composition: string };

/** Une consigne extraite de la notice, sans liaison de discours (« Par ailleurs, »). */
function tidyLine(line: string): string {
    const text = line.replace(/\s+/g, ' ').replace(/^Par ailleurs,\s*/i, '');

    return text.charAt(0).toUpperCase() + text.slice(1);
}

const kilograms = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 3 });

/** « Chaussettes: 79.0% Coton, 1.0% Élasthanne… » ⇒ « 79 % coton, 1 % élasthanne… » */
function readableComposition(composition: string): string {
    return composition
        .replace(/^[^:]*:\s*/, '')
        .split(',')
        .map((part) => {
            const match = /([\d.]+)%\s*(.+)/.exec(part.trim());

            return match
                ? `${Number(match[1])} % ${match[2].toLowerCase()}`
                : part.trim();
        })
        .join(', ');
}

/**
 * Seconde vie : faire durer, réparer, puis bien jeter. Uniquement des données du
 * catalogue (garanties, gestes d'entretien, fin de vie mesurée) : aucun chiffre ajouté.
 */
export default function SecondLifeSection({
    product,
    data,
}: SectionProps<SecondLifeData>) {
    const uid = useId();
    const workshop = product.data.workshop as WorkshopData | undefined;
    const climate = product.data.climate as ClimateData | undefined;
    const lots = product.data.lots as LotsData | undefined;
    const endOfLife = climate?.breakdown.find((row) => row.id === 'endOfLife');

    return (
        <SectionBox
            id={`${uid}-titre`}
            title="Le faire durer, puis lui trouver une suite"
        >
            <ol className="grid gap-2">
                {data.tips.map((tip, index) => (
                    <li
                        key={tip}
                        className="grid grid-cols-[2rem_1fr] items-start gap-2"
                    >
                        <span
                            aria-hidden="true"
                            className="grid size-7 place-items-center rounded-full border-2 border-ink bg-era-plaque font-semibold text-era-plaque-text"
                        >
                            {index + 1}
                        </span>
                        <span>{tip}</span>
                    </li>
                ))}
            </ol>

            {workshop && (
                <div className="mt-4 grid gap-3 sm:grid-cols-2">
                    <div>
                        <h3 className="font-semibold">Garanties</h3>
                        <ul className="mt-1 grid gap-0.5 text-sm">
                            {workshop.guarantee.map((row) => (
                                <li key={row.part}>
                                    {row.part} : <strong>{row.duration}</strong>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div>
                        <h3 className="font-semibold">
                            Trois gestes pour durer
                        </h3>
                        <ul className="mt-1 grid gap-1 text-sm">
                            {workshop.maintenance.slice(0, 3).map((line) => (
                                <li key={line}>{tidyLine(line)}</li>
                            ))}
                        </ul>
                    </div>
                </div>
            )}

            {(endOfLife || lots) && (
                <p className="mt-4 text-sm">
                    {lots && (
                        <>
                            Composition :{' '}
                            {readableComposition(lots.composition)}.{' '}
                        </>
                    )}
                    {endOfLife && (
                        <>
                            Fin de vie mesurée par Decathlon :{' '}
                            {kilograms.format(endOfLife.value)} {climate?.unit}{' '}
                            pour le lot.
                        </>
                    )}
                </p>
            )}
        </SectionBox>
    );
}
