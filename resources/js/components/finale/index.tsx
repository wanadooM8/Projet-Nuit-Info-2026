import { lazy, Suspense, useLayoutEffect, useState } from 'react';
import { on } from '@/lib/events';

/**
 * Finale 2046 (MAS-05) : déclencheur léger, monté sur toutes les pages par le layout.
 * La boîte de dialogue (questions, textes, styles) est chargée seulement quand on
 * arrive en 2046 (GRN-02) : elle ne pèse rien dans le bundle commun.
 */

const FINALE_YEAR = 2046;
const START_DELAY_MS = 900;
export const SEEN_KEY = 'kairo:finale';

const FinaleDialog = lazy(() => import('./dialog'));

function alreadySeen(): boolean {
    try {
        return window.sessionStorage.getItem(SEEN_KEY) !== null;
    } catch {
        return false;
    }
}

export default function Finale() {
    const [active, setActive] = useState(false);

    // Abonnement en layout effect : le couloir annonce la première salle dans ses effets.
    useLayoutEffect(() => {
        let timer: number | undefined;

        const stop = on('museum:room-entered', ({ year }) => {
            window.clearTimeout(timer);

            if (year !== FINALE_YEAR || alreadySeen()) {
                return;
            }

            void import('./dialog');
            timer = window.setTimeout(() => {
                setActive(true);
            }, START_DELAY_MS);
        });

        return () => {
            window.clearTimeout(timer);
            stop();
        };
    }, []);

    return active ? (
        <Suspense fallback={null}>
            <FinaleDialog
                onClose={() => {
                    setActive(false);
                }}
            />
        </Suspense>
    ) : null;
}
