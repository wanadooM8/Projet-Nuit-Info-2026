import { Head, Link } from '@inertiajs/react';
import { useId, useState } from 'react';
import { year as museumYear } from '@/routes/museum';
import { index as shopIndex } from '@/routes/shop';

type MapExhibit = {
    year: number;
    title: string;
    tagline: string;
    kind: 'real' | 'present' | 'imagined';
    placeholder: boolean;
};

type MapEra = {
    id: number;
    name: string;
    start_year: number;
    end_year: number;
    exhibits: MapExhibit[];
};

type Filter = 'all' | 'real' | 'imagined';

const FILTERS: Array<{ value: Filter; label: string }> = [
    { value: 'all', label: 'Toutes les salles' },
    { value: 'real', label: 'Objets réels (2006–2025)' },
    { value: 'imagined', label: 'Objets imaginés (2027–2046)' },
];

const KIND_LABELS: Record<MapExhibit['kind'], string> = {
    real: 'objet réel',
    present: 'le présent',
    imagined: 'objet imaginé',
};

/** Le présent (2026) reste visible quel que soit le filtre : c'est le point d'arrivée. */
function matches(exhibit: MapExhibit, filter: Filter): boolean {
    return (
        filter === 'all' ||
        exhibit.kind === 'present' ||
        exhibit.kind === filter
    );
}

/**
 * Plan du musée (MUS-10) : alternative textuelle complète au couloir
 * (SPEC.md § 2), les 41 salles groupées par époque, avec un filtre réel / imaginé.
 */
export default function Map({ eras }: { eras: MapEra[] }) {
    const [filter, setFilter] = useState<Filter>('all');
    const filterName = useId();
    const shown = eras.flatMap((era) =>
        era.exhibits.filter((exhibit) => matches(exhibit, filter)),
    ).length;

    return (
        <>
            <Head title="Plan du musée" />
            <div className="relative z-10 mx-auto max-w-3xl px-3 pt-32 pb-40 text-ink sm:pt-36">
                <section className="rounded-md border-[3px] border-ink bg-cream p-5 shadow-[4px_4px_0_var(--ink)] sm:p-6">
                    <h1 className="text-3xl font-semibold">Plan du musée</h1>
                    <p className="mt-2">
                        41 salles, une par année, de 2006 à 2046. On arrive en
                        2026 : à gauche le passé réel, à droite le futur
                        imaginé. Chaque lien ouvre la salle dans le couloir. La
                        boutique du musée vous attend au bout du plan.
                    </p>

                    <fieldset className="mt-4">
                        <legend className="font-semibold">Afficher</legend>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {FILTERS.map((option) => (
                                <label
                                    key={option.value}
                                    className="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink px-3 py-1.5 text-sm has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"
                                >
                                    <input
                                        type="radio"
                                        name={filterName}
                                        value={option.value}
                                        checked={filter === option.value}
                                        onChange={() => {
                                            setFilter(option.value);
                                        }}
                                        className="size-4 accent-ink"
                                    />
                                    {option.label}
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    <p
                        className="mt-2 text-sm"
                        role="status"
                        aria-live="polite"
                    >
                        {shown} salle{shown > 1 ? 's' : ''} affichée
                        {shown > 1 ? 's' : ''}.
                    </p>
                </section>

                {eras.map((era) => {
                    const exhibits = era.exhibits.filter((exhibit) =>
                        matches(exhibit, filter),
                    );

                    if (exhibits.length === 0) {
                        return null;
                    }

                    return (
                        <section
                            key={era.id}
                            data-era={era.id}
                            aria-labelledby={`epoque-${era.id}`}
                            className="mt-6 rounded-md border-[3px] border-ink bg-cream shadow-[4px_4px_0_var(--ink)]"
                        >
                            <h2
                                id={`epoque-${era.id}`}
                                className="border-b-[3px] border-ink bg-era px-5 py-2 text-xl font-semibold text-era-on"
                            >
                                {era.name}{' '}
                                <span className="font-normal">
                                    · {era.start_year}–{era.end_year}
                                </span>
                            </h2>
                            <ol className="divide-y-2 divide-ink/15">
                                {exhibits.map((exhibit) => (
                                    <li key={exhibit.year}>
                                        <Link
                                            href={museumYear(exhibit.year).url}
                                            className="flex gap-4 px-5 py-3 hover:bg-era-plaque/40 focus-visible:outline-3 focus-visible:-outline-offset-4 focus-visible:outline-ink"
                                        >
                                            <span className="w-12 shrink-0 font-semibold text-era-strong tabular-nums">
                                                {exhibit.year}
                                            </span>
                                            <span className="min-w-0">
                                                <span className="block font-semibold underline decoration-2 underline-offset-2">
                                                    {exhibit.placeholder
                                                        ? 'Salle en travaux'
                                                        : exhibit.title}
                                                </span>
                                                {exhibit.placeholder ? null : (
                                                    <span className="block text-sm">
                                                        {exhibit.tagline}
                                                    </span>
                                                )}
                                                <span className="mt-0.5 block text-xs">
                                                    {KIND_LABELS[exhibit.kind]}
                                                </span>
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ol>
                        </section>
                    );
                })}

                <Link
                    href={shopIndex().url}
                    className="mt-6 flex items-center justify-between gap-4 rounded-md border-[3px] border-ink bg-cream px-5 py-4 shadow-[4px_4px_0_var(--ink)] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink motion-safe:transition-transform motion-safe:hover:-translate-y-0.5"
                >
                    <span className="min-w-0">
                        <span className="block text-xl font-semibold underline decoration-2 underline-offset-2">
                            Boutique du musée
                        </span>
                        <span className="block text-sm">
                            Sortie par la boutique, comme dans tout musée : des
                            répliques des objets exposés, et du vrai matériel de
                            sport.
                        </span>
                    </span>
                    <span aria-hidden="true" className="text-2xl font-semibold">
                        →
                    </span>
                </Link>
            </div>
        </>
    );
}
