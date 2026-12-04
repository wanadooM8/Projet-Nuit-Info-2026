import { ERAS, eraOf } from './eras';

/**
 * Cadran des époques (design.md § 6.2), en haut à droite : 4 quarts libellés
 * 06 · 16 · 26 · 36 (en haut, à droite, en bas, à gauche, comme la maquette).
 * Le quart de l'époque courante est rempli à sa couleur ; chaque quart est un
 * bouton qui mène à la première année de l'époque. L'aiguille tourne au
 * changement d'époque (sans animation si reduced-motion).
 */

/** Place de chaque quart dans la grille 2 × 2, avant la rotation de 45°. */
const QUARTERS: Record<number, { cell: string; corner: string }> = {
    1: { cell: 'col-start-1 row-start-1', corner: 'rounded-tl-full' },
    2: { cell: 'col-start-2 row-start-1', corner: 'rounded-tr-full' },
    3: { cell: 'col-start-2 row-start-2', corner: 'rounded-br-full' },
    4: { cell: 'col-start-1 row-start-2', corner: 'rounded-bl-full' },
};

export function EraDial({
    year,
    onTravel,
}: {
    year: number;
    onTravel: (year: number) => void;
}) {
    const current = eraOf(year);
    const needleAngle = (current.id - 1) * 90;

    return (
        <nav
            aria-label="Cadran des époques"
            className="fixed top-3 right-3 z-30 size-20 rounded-full border-[3px] border-ink bg-cream shadow-[3px_3px_0_var(--ink)] sm:size-24"
        >
            <ul className="grid size-full rotate-45 grid-cols-2 grid-rows-2 overflow-hidden rounded-full">
                {ERAS.map((era) => {
                    const active = era.id === current.id;
                    const quarter = QUARTERS[era.id];

                    return (
                        <li
                            key={era.id}
                            data-era={era.id}
                            className={`${quarter.cell} flex`}
                        >
                            <button
                                type="button"
                                aria-current={active ? 'true' : undefined}
                                aria-label={`${era.name}, ${era.start_year}–${era.end_year} : aller en ${era.start_year}`}
                                onClick={() => {
                                    onTravel(era.start_year);
                                }}
                                className={`${quarter.corner} flex size-full items-center justify-center border border-ink text-xs font-semibold focus-visible:outline-3 focus-visible:-outline-offset-4 focus-visible:outline-ink sm:text-sm ${
                                    active
                                        ? 'bg-era text-era-on'
                                        : 'bg-cream text-ink hover:bg-era hover:text-era-on'
                                }`}
                            >
                                <span aria-hidden="true" className="-rotate-45">
                                    {String(era.start_year).slice(2)}
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ul>
            <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 m-auto block size-full motion-safe:transition-transform motion-safe:duration-500"
                style={{ transform: `rotate(${needleAngle}deg)` }}
            >
                <span className="absolute top-[22%] left-1/2 h-[28%] w-[3px] -translate-x-1/2 rounded-full bg-ink" />
                <span className="absolute top-1/2 left-1/2 size-3 -translate-1/2 rounded-full border-2 border-ink bg-[#e9c46a]" />
            </span>
        </nav>
    );
}
