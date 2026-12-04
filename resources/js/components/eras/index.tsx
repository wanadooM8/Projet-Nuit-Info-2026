import { usePage } from '@inertiajs/react';
import { lazy, Suspense, useEffect, useRef } from 'react';
import type { ComponentType } from 'react';
import '@/components/parallax/backdrop.css';

export type EraBackdropProps = {
    /** Position initiale ; ensuite le couloir pilote le décor via `setBackdropX`. */
    x?: number;
};

type XListener = (x: number) => void;

let currentX = 0;
/** Vrai dès que le couloir a publié une position : sinon le décor suit l'année de la page. */
let corridorDriven = false;
const xListeners = new Set<XListener>();

/**
 * Le couloir (MUS-01) publie ici sa position à chaque image : le décor écrit
 * `--x` directement dans le DOM, sans re-render React.
 */
export function setBackdropX(x: number): void {
    currentX = x;
    corridorDriven = true;
    xListeners.forEach((listener) => {
        listener(x);
    });
}

const ERA_COUNT = 4;
const FIRST_YEAR = 2006;
const ARRIVAL_YEAR = 2026;
/** Index de la première salle de chaque époque suivante (2016, 2026, 2036). */
const ERA_BOUNDARIES = [10, 20, 30];

/**
 * Contenu propre à chaque époque, chargé par convention depuis
 * `./era-{n}/index.tsx` (MUS-03…06) sans toucher à ce fichier.
 */
const eraModules = import.meta.glob<{ default: ComponentType }>(
    './era-*/index.tsx',
);

const EraContent: Record<number, ComponentType | undefined> = {};

for (let era = 1; era <= ERA_COUNT; era++) {
    const loader = eraModules[`./era-${era}/index.tsx`];

    if (loader) {
        EraContent[era] = lazy(loader);
    }
}

/**
 * Opacité de chaque époque : position continue `p` (0…3) dans la frise,
 * le fondu a lieu entre la dernière année d'une époque et la première de la suivante.
 */
export function eraOpacities(roomIndex: number): number[] {
    const p = ERA_BOUNDARIES.reduce(
        (sum, boundary) =>
            sum + Math.min(1, Math.max(0, roomIndex - (boundary - 1))),
        0,
    );

    return Array.from({ length: ERA_COUNT }, (_, k) =>
        Math.max(0, 1 - Math.abs(p - k)),
    );
}

/**
 * Décor d'époque en parallaxe (MUS-02) : 4 pièces superposées dont l'opacité
 * suit `x`. Seules `--x` et l'opacité sont écrites : aucun re-render des calques.
 */
export function EraBackdrop({ x }: EraBackdropProps) {
    const root = useRef<HTMLDivElement>(null);
    const { currentYear } = usePage<{ currentYear?: number }>().props;

    useEffect(() => {
        const node = root.current;

        if (!node) {
            return;
        }

        const apply = (value: number) => {
            const roomIndex = value / Math.max(1, window.innerWidth);
            const opacities = eraOpacities(roomIndex);

            node.style.setProperty('--x', String(value));
            node.querySelectorAll<HTMLElement>('.wl').forEach((layer, k) => {
                layer.style.opacity = String(opacities[k]);
                layer.dataset.hidden = String(opacities[k] === 0);
            });
        };

        // Hors couloir (/plan, /aide…), le décor montre l'époque de l'année de la page (2026 par défaut),
        // comme l'étiquette d'époque.
        const pageX =
            ((currentYear ?? ARRIVAL_YEAR) - FIRST_YEAR) *
            Math.max(1, window.innerWidth);

        apply(x ?? (corridorDriven ? currentX : pageX));
        xListeners.add(apply);

        return () => {
            xListeners.delete(apply);
        };
    }, [x, currentYear]);

    return (
        <div ref={root} className="era-backdrop" aria-hidden="true">
            {Array.from({ length: ERA_COUNT }, (_, k) => {
                const era = k + 1;
                const Content = EraContent[era];

                return (
                    <div key={era} className="wl" data-era={era}>
                        {Content ? (
                            <Suspense fallback={null}>
                                <Content />
                            </Suspense>
                        ) : (
                            <>
                                <div className="wl-layer wl-outside" />
                                <div className="wl-layer wl-wall" />
                                <div className="wl-layer wl-side wl-side-l" />
                                <div className="wl-layer wl-side wl-side-r" />
                                <div className="wl-layer wl-ceiling" />
                                <div className="wl-layer wl-floor" />
                                <div className="wl-layer wl-furniture" />
                            </>
                        )}
                        <div className="wl-layer wl-vignette" />
                    </div>
                );
            })}
        </div>
    );
}
