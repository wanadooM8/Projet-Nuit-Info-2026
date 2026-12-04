/**
 * Hook React pour le moteur de la mascotte — MAS-02.
 *
 * Monté par le composant de MAS-01 (ou directement par le layout via le
 * placeholder FND-02). Gère le cycle de vie du moteur : abonnement au bus
 * au montage, désabonnement au démontage, et lecture des réglages depuis
 * localStorage (gérés par MAS-01).
 *
 * Exemple :
 * ```tsx
 * const { say, settings, lastSaid } = useMascotEngine(lines, getMalice);
 * ```
 */

import { useCallback, useEffect, useRef, useState } from 'react';

import {
    MascotEngine,
    type MascotLines,
    type MascotSettings,
    type MuseumEventName,
    type MuseumEvents,
} from './engine';

const STORAGE_KEY = 'musee-mascot-settings';

const DEFAULT_SETTINGS: MascotSettings = {
    verbosity: 2,
    clippy: false,
};

/** Lit les réglages enregistrés en localStorage (MAS-01 les écrit). */
function loadSettings(): MascotSettings {
    if (typeof window === 'undefined' || !localStorage) {
        return DEFAULT_SETTINGS;
    }
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return DEFAULT_SETTINGS;
        }
        return {
            ...DEFAULT_SETTINGS,
            ...(JSON.parse(raw) as Partial<MascotSettings>),
        };
    } catch {
        return DEFAULT_SETTINGS;
    }
}

/** Hook qui crée et abonne le moteur de la mascotte. */
export function useMascotEngine(
    lines: MascotLines,
    options: { getMalice?: (year: number) => number } = {},
): {
    engine: MascotEngine;
    settings: MascotSettings;
    lastSaid: string | null;
    say: (
        context: MuseumEventName,
        payload: MuseumEvents[MuseumEventName],
    ) => void;
} {
    const [settings] = useState<MascotSettings>(loadSettings);
    const [lastSaid, setLastSaid] = useState<string | null>(null);

    const engineRef = useRef<MascotEngine | null>(null);

    if (!engineRef.current) {
        engineRef.current = new MascotEngine(lines, {
            settings,
            getMalice: options.getMalice,
        });
    }
    const engine = engineRef.current;

    useEffect(() => {
        engine.updateSettings(settings);
    }, [settings, engine]);

    useEffect(() => {
        engine.subscribe();
        return () => {
            engine.unsubscribe();
        };
    }, [engine]);

    const say = useCallback(
        (context: MuseumEventName, payload: MuseumEvents[MuseumEventName]) => {
            engine.say(context, payload);
        },
        [engine],
    );

    useEffect(() => {
        const said = engine.getLastSaid();
        if (said !== null && said !== lastSaid) {
            setLastSaid(said);
        }
    }, [engine, lastSaid]);

    return {
        engine,
        settings,
        lastSaid,
        say,
    };
}

/** Écrit les réglages en localStorage (appelé par le panneau MAS-01). */
export function saveMascotSettings(partial: Partial<MascotSettings>): void {
    if (typeof window === 'undefined' || !localStorage) {
        return;
    }
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        const current = raw ? (JSON.parse(raw) as Partial<MascotSettings>) : {};
        localStorage.setItem(
            STORAGE_KEY,
            JSON.stringify({ ...current, ...partial }),
        );
    } catch {
        // Ignore les erreurs de stockage (mode privé, quota…)
    }
}
