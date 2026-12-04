import { useId } from 'react';
import { MascotArt } from '@/components/mascot-art';
import type { SectionProps } from '@/components/shop/sections/types';

type CertificateData = {
    series: string;
    number: number;
    total: number;
    signedBy: string;
    note: string;
};

/** Sceau du certificat : une pastille sticker crantée, à la couleur de l'époque. */
function Seal({ year }: { year: string }) {
    const teeth = Array.from({ length: 16 }, (_, index) => {
        const angle = (index / 16) * Math.PI * 2;

        return `${50 + Math.cos(angle) * 46},${50 + Math.sin(angle) * 46}`;
    });
    const valleys = Array.from({ length: 16 }, (_, index) => {
        const angle = ((index + 0.5) / 16) * Math.PI * 2;

        return `${50 + Math.cos(angle) * 39},${50 + Math.sin(angle) * 39}`;
    });
    const points = teeth.flatMap((tooth, index) => [tooth, valleys[index]]);

    return (
        <svg
            viewBox="0 0 100 100"
            className="size-24 shrink-0"
            aria-hidden="true"
        >
            <polygon
                points={points.join(' ')}
                className="fill-era stroke-ink"
                strokeWidth="3"
                strokeLinejoin="round"
            />
            <circle
                cx="50"
                cy="50"
                r="31"
                className="fill-cream stroke-ink"
                strokeWidth="3"
            />
            <text
                x="50"
                y="47"
                textAnchor="middle"
                className="fill-ink text-[10px] font-semibold"
            >
                RÉPLIQUE
            </text>
            <text
                x="50"
                y="62"
                textAnchor="middle"
                className="fill-ink text-[13px] font-semibold"
            >
                {year}
            </text>
        </svg>
    );
}

/** Signature manuscrite de Kairo, tracée d'un seul trait. */
function Signature() {
    return (
        <svg viewBox="0 0 160 48" className="h-12 w-40" aria-hidden="true">
            <path
                d="M6 34 C10 14 16 10 18 30 C20 40 24 16 30 18 L26 38 M30 26 C38 18 42 34 48 26 C52 20 54 34 60 30 C66 26 64 18 72 22 C78 26 74 36 82 32 C92 26 96 30 104 28 C116 24 130 30 154 20"
                className="fill-none stroke-ink"
                strokeWidth="2.5"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}

/**
 * Certificat de réplique numéroté (SHP-08) : un sticker « papier officiel », signé
 * par Kairo, avec sa petite remarque. Le numéro est lu en entier par les lecteurs d'écran.
 */
export default function CertificateSection({
    data,
}: SectionProps<CertificateData>) {
    const uid = useId();
    const titleId = `${uid}-titre`;
    const year = /(\d{4})$/.exec(data.series)?.[1] ?? data.series;

    return (
        <section
            aria-labelledby={titleId}
            className="rounded-md border-[3px] border-ink bg-cream p-2 text-ink shadow-[4px_4px_0_var(--ink)]"
        >
            <div className="rounded-sm border-2 border-dashed border-ink/60 p-4 sm:p-5">
                <div className="flex flex-wrap items-center gap-4">
                    <Seal year={year} />
                    <div className="min-w-0">
                        <h2 id={titleId} className="text-xl font-semibold">
                            Certificat de réplique
                        </h2>
                        <p className="mt-1 text-sm">Série {data.series}</p>
                        <p className="mt-1 text-2xl font-semibold text-era-strong tabular-nums">
                            n° {data.number}{' '}
                            <span className="text-base font-normal text-ink">
                                sur {data.total}
                            </span>
                        </p>
                    </div>
                </div>

                <p className="mt-4">
                    Le musée certifie que cet objet est une réplique, numérotée
                    et non fonctionnelle, de l'original exposé dans ses salles.
                </p>

                <div className="mt-4 flex flex-wrap items-end justify-between gap-4 border-t-2 border-ink/20 pt-3">
                    <div>
                        <p className="text-sm">Signé :</p>
                        <Signature />
                        <p className="font-semibold">{data.signedBy}</p>
                    </div>
                    <figure className="flex max-w-xs items-end gap-2">
                        <MascotArt mood="teasing" size={40} />
                        <figcaption className="rounded-md border-2 border-ink bg-cream px-3 py-2 text-sm">
                            <span className="sr-only">
                                {data.signedBy} ajoute :{' '}
                            </span>
                            {data.note}
                        </figcaption>
                    </figure>
                </div>
            </div>
        </section>
    );
}
