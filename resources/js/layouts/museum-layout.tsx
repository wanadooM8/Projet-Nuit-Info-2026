import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { EraBackdrop } from '@/components/eras';
import Finale from '@/components/finale';
import Intro from '@/components/intro';
import Mascot from '@/components/mascot';
import YearMenu from '@/components/year-menu';

const FIRST_YEAR = 2006;
const ARRIVAL_YEAR = 2026;

/** Époque 1–4 d'une année (design.md § 8 : la 4ᵉ compte 11 années). */
export function eraForYear(year: number): number {
    return Math.min(4, Math.floor((year - FIRST_YEAR) / 10) + 1);
}

/**
 * Layout commun à toutes les pages (branché dans app.tsx).
 *
 * Chaque piste remplace SON composant placeholder (mascotte, menu, intro,
 * finale, décor d'époque) sans modifier ce fichier — SPEC.md § 9.1.
 */
export default function MuseumLayout({ children }: { children: ReactNode }) {
    const { currentYear } = usePage<{ currentYear?: number }>().props;
    const era = eraForYear(currentYear ?? ARRIVAL_YEAR);

    return (
        <div data-era={era} className="relative min-h-dvh">
            <a
                href="#contenu"
                className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:text-black"
            >
                Aller au contenu
            </a>
            <EraBackdrop x={0} />
            <YearMenu />
            <main id="contenu">{children}</main>
            <Mascot />
            <Intro />
            <Finale />
        </div>
    );
}
