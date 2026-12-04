import { router, usePage } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import { emit, useMuseumEvent } from '@/lib/events';
import { year as museumYear } from '@/routes/museum';
import { EraDial } from './dial';
import { ERAS, eraOf } from './eras';
import type { MenuEra } from './eras';

/**
 * Étiquette d'époque + menu des années (MUS-07, design.md § 6.1, SPEC.md § 7)
 * et cadran des époques (design.md § 6.2).
 *
 * Un clic sur l'étiquette (ou `M`) déplie la grille des 41 années groupées par
 * époque ; Échap la referme. Dans le couloir, choisir une année émet
 * `museum:travel` (le couloir défile jusqu'à elle) ; ailleurs, on navigue vers
 * `/annee/{year}`. Le raccourci `M` est désactivable (WCAG 2.1.4).
 */

const ARRIVAL_YEAR = 2026;
const CORRIDOR_COMPONENT = 'museum/corridor';
const SHORTCUT_KEY = 'musee:raccourci-m';

type PageProps = {
    currentYear?: number;
    exhibits?: { year: number; title: string }[];
};

function yearsOf(era: MenuEra): number[] {
    return Array.from(
        { length: era.end_year - era.start_year + 1 },
        (_, k) => era.start_year + k,
    );
}

function loadShortcut(): boolean {
    try {
        return window.localStorage.getItem(SHORTCUT_KEY) !== 'off';
    } catch {
        return true;
    }
}

function saveShortcut(enabled: boolean): void {
    try {
        window.localStorage.setItem(SHORTCUT_KEY, enabled ? 'on' : 'off');
    } catch {
        // stockage indisponible : réglage valable pour la page
    }
}

/** Saute vers une année : défilement dans le couloir, navigation ailleurs. */
export function useTravel(currentYear: number): (target: number) => void {
    const { component } = usePage();

    return (target: number) => {
        if (component === CORRIDOR_COMPONENT) {
            if (target !== currentYear) {
                emit('museum:travel', { from: currentYear, to: target });
            }

            return;
        }

        router.visit(museumYear(target).url);
    };
}

export default function YearMenu() {
    const page = usePage<PageProps>().props;
    const [year, setYear] = useState(page.currentYear ?? ARRIVAL_YEAR);
    const [open, setOpen] = useState(false);
    const [shortcut, setShortcut] = useState(true);
    const panelId = useId();
    const toggle = useRef<HTMLButtonElement>(null);
    const panel = useRef<HTMLDivElement>(null);
    const travel = useTravel(year);
    const era = eraOf(year);

    const titles = new Map(
        (page.exhibits ?? []).map((exhibit) => [exhibit.year, exhibit.title]),
    );

    useEffect(() => {
        setShortcut(loadShortcut());
    }, []);

    useEffect(() => {
        if (page.currentYear !== undefined) {
            setYear(page.currentYear);
        }
    }, [page.currentYear]);

    useMuseumEvent('museum:room-entered', (payload) => {
        setYear(payload.year);
    });

    useEffect(() => {
        if (open) {
            panel.current
                ?.querySelector<HTMLElement>('[aria-current="true"]')
                ?.focus();
        }
    }, [open]);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && open) {
                setOpen(false);
                toggle.current?.focus();

                return;
            }

            const target = event.target;
            const typing =
                target instanceof Element &&
                target.closest('input, textarea, select, [contenteditable]');

            if (
                shortcut &&
                !typing &&
                !event.altKey &&
                !event.ctrlKey &&
                !event.metaKey &&
                (event.key === 'm' || event.key === 'M') &&
                !document.querySelector('dialog[open]')
            ) {
                event.preventDefault();
                setOpen((value) => !value);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => {
            window.removeEventListener('keydown', onKey);
        };
    }, [open, shortcut]);

    const choose = (target: number) => {
        setOpen(false);
        toggle.current?.focus();
        travel(target);
    };

    return (
        <>
            <nav
                aria-label="Époques et années"
                className={`fixed top-3 left-3 text-ink ${open ? 'z-50' : 'z-30'}`}
            >
                <button
                    ref={toggle}
                    type="button"
                    aria-expanded={open}
                    aria-controls={panelId}
                    onClick={() => {
                        setOpen((value) => !value);
                    }}
                    className="block text-left focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-ink"
                >
                    <span className="sr-only">
                        Choisir une année (raccourci M). Époque actuelle :
                    </span>
                    <span className="block rounded-t-md border-[3px] border-ink bg-era px-3 py-1 text-lg leading-tight font-semibold text-era-on shadow-[3px_3px_0_var(--ink)]">
                        {era.start_year} – {era.end_year}
                    </span>
                    <span className="-mt-[3px] flex items-center gap-2 rounded-b-md border-[3px] border-ink bg-cream px-3 py-1 text-sm shadow-[3px_3px_0_var(--ink)]">
                        {era.name}
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 10 6"
                            className={`h-2 w-3 ${open ? 'rotate-180' : ''}`}
                        >
                            <path
                                d="M1 1l4 4 4-4"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            />
                        </svg>
                    </span>
                </button>

                <div
                    ref={panel}
                    id={panelId}
                    hidden={!open}
                    className="mt-3 max-h-[calc(100dvh-7rem)] w-[min(22rem,calc(100vw-1.5rem))] overflow-y-auto rounded-md border-[3px] border-ink bg-cream p-3 shadow-[4px_4px_0_var(--ink)]"
                >
                    <h2 className="text-base font-semibold">
                        Aller à une année
                    </h2>
                    {ERAS.map((menuEra) => (
                        <section
                            key={menuEra.id}
                            data-era={menuEra.id}
                            aria-labelledby={`${panelId}-era-${menuEra.id}`}
                            className="mt-3"
                        >
                            <h3
                                id={`${panelId}-era-${menuEra.id}`}
                                className="text-sm font-semibold text-era-strong"
                            >
                                {menuEra.name}{' '}
                                <span className="font-normal text-ink">
                                    · {menuEra.start_year}–{menuEra.end_year}
                                </span>
                            </h3>
                            <ul className="mt-1 grid grid-cols-5 gap-1.5 sm:grid-cols-6">
                                {yearsOf(menuEra).map((menuYear) => {
                                    const current = menuYear === year;
                                    const title = titles.get(menuYear);

                                    return (
                                        <li key={menuYear}>
                                            <button
                                                type="button"
                                                aria-current={
                                                    current ? 'true' : undefined
                                                }
                                                aria-label={
                                                    title
                                                        ? `${menuYear} : ${title}`
                                                        : undefined
                                                }
                                                title={title}
                                                onClick={() => {
                                                    choose(menuYear);
                                                }}
                                                className={`w-full rounded-md border-2 border-ink px-1 py-1 text-sm font-semibold tabular-nums focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink ${
                                                    current
                                                        ? 'bg-era text-era-on shadow-[2px_2px_0_var(--ink)]'
                                                        : 'bg-cream hover:bg-era hover:text-era-on'
                                                }`}
                                            >
                                                {menuYear}
                                            </button>
                                        </li>
                                    );
                                })}
                            </ul>
                        </section>
                    ))}
                    <label className="mt-4 flex items-center gap-2 border-t-2 border-ink pt-3 text-sm">
                        <input
                            type="checkbox"
                            checked={shortcut}
                            onChange={(event) => {
                                setShortcut(event.target.checked);
                                saveShortcut(event.target.checked);
                            }}
                            className="size-4 accent-ink"
                        />
                        Raccourci clavier M pour ouvrir ce menu
                    </label>
                </div>
            </nav>

            <EraDial year={year} onTravel={travel} />
        </>
    );
}
