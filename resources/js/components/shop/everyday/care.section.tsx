import { useId } from 'react';
import type { SectionProps } from '@/components/shop/sections/types';
import { SectionBox } from './section-box';

type CareData = {
    symbols: string[];
    advice: string[];
    guaranteeYears: number;
};

type LotsData = { composition?: string };

type Fibre = { name: string; percent: number };

/** « Chaussettes: 79.0% Coton, 1.0% Élasthanne… » ⇒ fibres triées de la plus présente à la moins présente. */
function parseComposition(text: string): Fibre[] {
    return [...text.matchAll(/([\d.]+)%\s*([^,]+)/g)]
        .map((match) => ({
            name: match[2].trim(),
            percent: Number(match[1]),
        }))
        .sort((a, b) => b.percent - a.percent);
}

const stroke = {
    className: 'fill-none stroke-ink',
    strokeWidth: 3,
    strokeLinejoin: 'round' as const,
    strokeLinecap: 'round' as const,
};

const cross = <path d="M6 6 L42 42 M42 6 L6 42" {...stroke} />;

/** Symboles d'entretien normalisés, dessinés dans le style du musée (pas d'emoji). */
function CareIcon({ label }: { label: string }) {
    const text = label.toLowerCase();
    let shape;

    if (text.includes('lavage') && text.includes('40')) {
        shape = (
            <>
                <path d="M6 14 L10 40 L38 40 L42 14" {...stroke} />
                <path
                    d="M6 14 C12 10 16 18 22 14 C28 10 32 18 42 14"
                    {...stroke}
                />
                <text
                    x="24"
                    y="34"
                    textAnchor="middle"
                    className="fill-ink text-[13px] font-semibold"
                >
                    40
                </text>
            </>
        );
    } else if (text.includes('nettoyer à sec')) {
        shape = (
            <>
                <circle cx="24" cy="24" r="16" {...stroke} />
                {cross}
            </>
        );
    } else if (text.includes('sèche-linge') && !text.includes('ne pas')) {
        shape = (
            <>
                <rect x="8" y="8" width="32" height="32" {...stroke} />
                <circle cx="24" cy="24" r="11" {...stroke} />
                <circle cx="24" cy="24" r="2.5" className="fill-ink" />
            </>
        );
    } else if (text.includes('repasser')) {
        shape = (
            <>
                <path
                    d="M8 36 L40 36 L40 26 C40 18 32 14 22 14 L14 14 C12 22 9 28 8 36 Z"
                    {...stroke}
                />
                {cross}
            </>
        );
    } else if (text.includes('blanchiment')) {
        shape = (
            <>
                <path d="M24 8 L42 40 L6 40 Z" {...stroke} />
                {cross}
            </>
        );
    } else {
        shape = <circle cx="24" cy="24" r="16" {...stroke} />;
    }

    return (
        <svg
            viewBox="0 0 48 48"
            className="size-12 shrink-0"
            aria-hidden="true"
        >
            {shape}
        </svg>
    );
}

/** Composition réelle du lot et consignes d'entretien avec leurs symboles. */
export default function CareSection({ product, data }: SectionProps<CareData>) {
    const uid = useId();
    const composition = (product.data.lots as LotsData | undefined)
        ?.composition;
    const fibres = composition ? parseComposition(composition) : [];

    return (
        <SectionBox
            id={`${uid}-titre`}
            title="De quoi elles sont faites, comment les laver"
        >
            {fibres.length > 0 ? (
                <ul className="flex flex-col gap-1.5" aria-label="Composition">
                    {fibres.map((fibre) => (
                        <li
                            key={fibre.name}
                            className="grid grid-cols-[8rem_1fr_3.5rem] items-center gap-2"
                        >
                            <span>{fibre.name}</span>
                            <span
                                aria-hidden="true"
                                className="h-4 rounded-sm border-2 border-ink bg-cream"
                            >
                                <span
                                    className="block h-full bg-era-accent"
                                    style={{ width: `${fibre.percent}%` }}
                                />
                            </span>
                            <span className="text-right tabular-nums">
                                {fibre.percent.toLocaleString('fr-FR')} %
                            </span>
                        </li>
                    ))}
                </ul>
            ) : null}

            <ul className="mt-4 grid gap-2 sm:grid-cols-2">
                {data.symbols.map((symbol) => (
                    <li key={symbol} className="flex items-center gap-3">
                        <CareIcon label={symbol} />
                        <span className="text-sm">{symbol}</span>
                    </li>
                ))}
            </ul>

            <ul className="mt-3 list-disc pl-5">
                {data.advice.map((line) => (
                    <li key={line}>{line}</li>
                ))}
                <li>
                    Garantie : {data.guaranteeYears} an
                    {data.guaranteeYears > 1 ? 's' : ''}.
                </li>
            </ul>
        </SectionBox>
    );
}
