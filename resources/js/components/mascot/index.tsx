import { usePage } from '@inertiajs/react';
import { useEffect, useId, useLayoutEffect, useRef, useState } from 'react';
import { MascotArt } from '@/components/mascot-art';
import { MascotEngine } from '@/features/mascot/engine';
import { startMascotHelp } from '@/features/mascot/help';
import { loadMascotLines } from '@/features/mascot/lines';
import type { MaliceLevel } from '@/features/mascot/malice';
import {
    applyMalice,
    corruptionForMalice,
    lieForRoom,
    maliceForYear,
} from '@/features/mascot/malice';
import type { MascotMood } from '@/lib/events';
import { on, useMuseumEvent } from '@/lib/events';
import { MOOD_LABELS, moodForMalice } from './moods';
import {
    VERBOSITY_LEVELS,
    dismissCurrent,
    displayDuration,
    getMascotState,
    hydrateMascot,
    say,
    updateSettings,
    useMascot,
} from './store';
import type { Verbosity } from './store';

export { say } from './store';

const ARRIVAL_YEAR = 2026;

type PageProps = {
    currentYear?: number;
    exhibits?: { year: number; title: string }[];
};

/**
 * Kairo, la mascotte (MAS-01) : fixe en bas à droite (design.md § 6.5),
 * bulle polie pour les lecteurs d'écran, réglages mémorisés.
 * Visuel : le sablier d'ART-05, de plus en plus corrompu avec l'année (MAS-03).
 */
export default function Mascot() {
    const { settings, current } = useMascot();
    const [panelOpen, setPanelOpen] = useState(false);
    const panelId = useId();
    const toggleRef = useRef<HTMLButtonElement>(null);
    const page = usePage<PageProps>().props;
    const [year, setYear] = useState(page.currentYear ?? ARRIVAL_YEAR);
    const malice = maliceForYear(year);

    const titles = useRef(new Map<number, string>());
    titles.current = new Map(
        (page.exhibits ?? []).map((exhibit) => [exhibit.year, exhibit.title]),
    );

    const engine = useRef<MascotEngine | null>(null);

    useEffect(() => {
        hydrateMascot();
    }, []);

    // Abonnements en layout effect : avant les effets du couloir, qui annoncent la première salle.
    useLayoutEffect(() => {
        let cancelled = false;
        let instance: MascotEngine | null = null;
        let firstRoom: { year: number; era: number } | null = null;

        // Les répliques arrivent en différé (GRN-02) : on retient la salle annoncée en attendant.
        const stopEarly = on('museum:room-entered', (payload) => {
            firstRoom = payload;
        });
        const stopListening = on('mascot:say', (payload) => {
            say(payload);
        });
        const stopHelp = startMascotHelp(page.currentYear);

        void loadMascotLines().then((lines) => {
            if (cancelled) {
                return;
            }

            stopEarly();
            instance = new MascotEngine(lines, {
                settings: {
                    verbosity: getMascotState().settings.verbosity,
                    clippy: getMascotState().settings.clippy,
                },
                getMalice: maliceForYear,
                getTitle: (y) => titles.current.get(y) ?? '',
                getMood: (level, context) =>
                    moodForMalice(level as MaliceLevel, context),
                getLie: lieForRoom,
            });
            instance.subscribe();
            engine.current = instance;

            if (firstRoom) {
                instance.say('museum:room-entered', firstRoom);
            }
        });

        return () => {
            cancelled = true;
            stopEarly();
            stopHelp();
            stopListening();
            instance?.unsubscribe();
            engine.current = null;
        };
    }, []);

    useEffect(() => {
        engine.current?.updateSettings({
            verbosity: settings.verbosity,
            clippy: settings.clippy,
        });
    }, [settings.verbosity, settings.clippy]);

    useEffect(() => {
        applyMalice(malice);
    }, [malice]);

    useMuseumEvent('museum:room-entered', (payload) => {
        setYear(payload.year);
    });

    useEffect(() => {
        if (!current) {
            return;
        }

        const duration = displayDuration(current, settings);

        if (duration === null) {
            return;
        }

        const timer = window.setTimeout(dismissCurrent, duration);

        return () => {
            window.clearTimeout(timer);
        };
    }, [current, settings]);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (event.key !== 'Escape') {
                return;
            }

            if (panelOpen) {
                setPanelOpen(false);
                toggleRef.current?.focus();
            } else if (current) {
                dismissCurrent();
            }
        };

        window.addEventListener('keydown', onKey);

        return () => {
            window.removeEventListener('keydown', onKey);
        };
    }, [panelOpen, current]);

    const mood: MascotMood = current?.mood ?? moodForMalice(malice);
    const muted = settings.verbosity === 0;
    const showBubble = current !== null && !settings.collapsed && !muted;

    return (
        <aside
            aria-label="Kairo, la mascotte du musée"
            className="fixed right-3 bottom-3 z-40 flex max-w-[calc(100vw-1.5rem)] flex-col items-end gap-2 text-[#2b2233]"
        >
            <div
                className={
                    showBubble
                        ? 'relative max-w-xs rounded-lg border-[3px] border-[#2b2233] bg-[#fbf6ea] px-4 py-3 text-sm shadow-[4px_4px_0_#2b2233] motion-safe:animate-[kairo-pop_0.2s_ease-out]'
                        : 'sr-only'
                }
            >
                {/* Zone annoncée : le texte seul, sans les boutons (lus une fois, pas à chaque bulle). */}
                <p role="status" aria-live="polite" aria-atomic="true">
                    {showBubble ? current.text : ''}
                </p>
                {showBubble ? (
                    <div className="mt-2 flex items-center gap-2">
                        {current.action ? (
                            <button
                                type="button"
                                onClick={() => {
                                    current.action?.run();
                                    dismissCurrent();
                                }}
                                className="min-h-6 rounded-full border-2 border-[#2b2233] bg-[#e9c46a] px-3 py-1 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                {current.action.label}
                            </button>
                        ) : null}
                        <button
                            type="button"
                            onClick={dismissCurrent}
                            className="min-h-6 rounded-full border-2 border-[#2b2233] px-3 py-1 text-xs focus-visible:outline-2 focus-visible:outline-offset-2"
                        >
                            Fermer
                        </button>
                    </div>
                ) : null}
            </div>

            {panelOpen ? (
                <section
                    id={panelId}
                    aria-label="Réglages de Kairo"
                    className="w-64 rounded-lg border-[3px] border-[#2b2233] bg-[#fbf6ea] p-4 text-sm shadow-[4px_4px_0_#2b2233]"
                >
                    <label
                        className="block font-semibold"
                        htmlFor={`${panelId}-verbosity`}
                    >
                        Bavardage : {VERBOSITY_LEVELS[settings.verbosity]}
                    </label>
                    <input
                        id={`${panelId}-verbosity`}
                        type="range"
                        min={0}
                        max={3}
                        step={1}
                        value={settings.verbosity}
                        aria-valuetext={VERBOSITY_LEVELS[settings.verbosity]}
                        onChange={(event) => {
                            updateSettings({
                                verbosity: Number(
                                    event.target.value,
                                ) as Verbosity,
                            });
                        }}
                        className="mt-1 w-full accent-[#8e3b6e]"
                    />
                    <div
                        className="flex justify-between text-xs"
                        aria-hidden="true"
                    >
                        {VERBOSITY_LEVELS.map((level) => (
                            <span key={level}>{level}</span>
                        ))}
                    </div>
                    <label className="mt-3 flex items-start gap-2">
                        <input
                            type="checkbox"
                            checked={settings.clippy}
                            onChange={(event) => {
                                updateSettings({
                                    clippy: event.target.checked,
                                });
                            }}
                            className="mt-1 accent-[#8e3b6e]"
                        />
                        <span>
                            <span className="font-semibold">Mode Clippy</span>
                            <br />
                            <span className="text-xs">
                                Insistant : les bulles restent jusqu'à ce que tu
                                les fermes (pour comparer).
                            </span>
                        </span>
                    </label>
                </section>
            ) : null}

            <div className="flex items-end gap-2">
                <button
                    type="button"
                    onClick={() => {
                        updateSettings({ verbosity: muted ? 2 : 0 });
                    }}
                    aria-pressed={muted}
                    className="rounded-full border-[3px] border-[#2b2233] bg-[#fbf6ea] px-3 py-1 text-xs font-semibold shadow-[2px_2px_0_#2b2233] focus-visible:outline-2 focus-visible:outline-offset-2"
                >
                    {muted ? 'Réveiller' : 'Faire taire'}
                </button>
                <button
                    ref={toggleRef}
                    type="button"
                    onClick={() => {
                        setPanelOpen((open) => !open);
                    }}
                    aria-expanded={panelOpen}
                    aria-controls={panelOpen ? panelId : undefined}
                    className="rounded-full border-[3px] border-[#2b2233] bg-[#fbf6ea] px-3 py-1 text-xs font-semibold shadow-[2px_2px_0_#2b2233] focus-visible:outline-2 focus-visible:outline-offset-2"
                >
                    Réglages
                </button>
                <button
                    type="button"
                    onClick={() => {
                        updateSettings({ collapsed: !settings.collapsed });
                    }}
                    aria-pressed={settings.collapsed}
                    className="rounded-full border-[3px] border-[#2b2233] bg-[#fbf6ea] px-3 py-1 text-xs font-semibold shadow-[2px_2px_0_#2b2233] focus-visible:outline-2 focus-visible:outline-offset-2"
                >
                    {settings.collapsed ? 'Agrandir' : 'Réduire'}
                </button>
                <div
                    role="img"
                    aria-label={`Kairo, humeur ${MOOD_LABELS[mood]}`}
                    data-malice={malice}
                    className={muted ? 'opacity-50 grayscale' : undefined}
                >
                    <MascotArt
                        mood={mood}
                        corruption={corruptionForMalice(malice)}
                        size={settings.collapsed ? 32 : 56}
                    />
                </div>
            </div>
        </aside>
    );
}
