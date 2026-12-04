import { Link } from '@inertiajs/react';
import { useId } from 'react';
import type { SectionProps } from '@/components/shop/sections/types';
import { year as museumYear } from '@/routes/museum';

type ProvenanceData = {
    year: number;
    room: string;
    place: string;
    excerpt: string;
};

/**
 * Provenance d'un souvenir (SHP-08) : un cartel de musée, à la couleur de l'époque de
 * l'objet, qui cite la fiche de la salle et y renvoie.
 */
export default function ProvenanceSection({
    data,
}: SectionProps<ProvenanceData>) {
    const uid = useId();
    const titleId = `${uid}-titre`;

    return (
        <section
            aria-labelledby={titleId}
            className="overflow-hidden rounded-md border-[3px] border-ink bg-cream text-ink shadow-[4px_4px_0_var(--ink)]"
        >
            <h2
                id={titleId}
                className="flex flex-wrap items-baseline justify-between gap-x-4 border-b-[3px] border-ink bg-era px-5 py-2 text-xl font-semibold text-era-on"
            >
                <span>Provenance</span>
                <span className="text-base font-normal tabular-nums">
                    Salle {data.year}
                </span>
            </h2>

            <div className="p-5">
                <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                    <dt className="font-semibold">Original</dt>
                    <dd>exposé dans la salle {data.year} du musée</dd>
                    <dt className="font-semibold">Lieu</dt>
                    <dd>{data.place}</dd>
                </dl>

                <blockquote className="mt-4 border-l-[6px] border-era-strong pl-4 italic">
                    <p>{data.excerpt}</p>
                    <footer className="mt-1 text-sm not-italic">
                        Extrait du cartel de la salle {data.year}
                    </footer>
                </blockquote>

                <p className="mt-4">
                    <Link
                        href={museumYear(data.year).url}
                        className="inline-block rounded-sm border-2 border-ink bg-era-plaque px-3 py-1 font-semibold text-era-plaque-text underline decoration-2 underline-offset-2 shadow-[2px_2px_0_var(--ink)] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        Voir l'original dans la salle {data.year}
                    </Link>
                </p>
            </div>
        </section>
    );
}
