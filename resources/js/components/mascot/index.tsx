import { useEffect, useId, useRef, useState } from 'react';
import type { MascotMood } from '@/lib/events';
import { useMuseumEvent } from '@/lib/events';
import {
    VERBOSITY_LEVELS,
    dismissCurrent,
    displayDuration,
    hydrateMascot,
    say,
    updateSettings,
    useMascot,
} from './store';
import type { Verbosity } from './store';

export { say } from './store';

const FACES: Record<MascotMood, string> = {
    neutral: '◕ ‿ ◕',
    happy: '◕ ᴗ ◕',
    teasing: '◕ ‿ ↗',
    sly: '◔ ‿ ◔',
    menacing: '▼ _ ▼',
    glitch: '▓ ⌓ ▒',
};

const MOOD_LABELS: Record<MascotMood, string> = {
    neutral: 'calme',
    happy: 'content',
    teasing: 'taquin',
    sly: 'sournois',
    menacing: 'menaçant',
    glitch: 'glitché',
};

/**
 * Kairo, la mascotte (MAS-01) : fixe en bas à droite (design.md § 6.5),
 * bulle polie pour les lecteurs d'écran, réglages mémorisés.
 * Le visuel définitif viendra d'ART-05 : en attendant, un sablier-écran en CSS.
 */
export default function Mascot() {
    const { settings, current } = useMascot();
    const [panelOpen, setPanelOpen] = useState(false);
    const panelId = useId();
    const toggleRef = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        hydrateMascot();
    }, []);

    useMuseumEvent('mascot:say', (payload) => {
        say(payload);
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

    const mood: MascotMood = current?.mood ?? 'neutral';
    const muted = settings.verbosity === 0;
    const showBubble = current !== null && !settings.collapsed && !muted;

    return (
        <aside
            aria-label="Kairo, la mascotte du musée"
            className="fixed right-3 bottom-3 z-40 flex max-w-[calc(100vw-1.5rem)] flex-col items-end gap-2 text-[#2b2233]"
        >
            <div
                role="status"
                aria-live="polite"
                aria-atomic="true"
                className={
                    showBubble
                        ? 'relative max-w-xs rounded-2xl border-[3px] border-[#2b2233] bg-[#fbf6ea] px-4 py-3 text-sm shadow-[4px_4px_0_#2b2233] motion-safe:animate-[kairo-pop_0.2s_ease-out]'
                        : 'sr-only'
                }
            >
                {current && !settings.collapsed && !muted ? (
                    <>
                        <p>{current.text}</p>
                        <div className="mt-2 flex items-center gap-2">
                            {current.action ? (
                                <button
                                    type="button"
                                    onClick={() => {
                                        current.action?.run();
                                        dismissCurrent();
                                    }}
                                    className="rounded-full border-2 border-[#2b2233] bg-[#e9c46a] px-3 py-1 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2"
                                >
                                    {current.action.label}
                                </button>
                            ) : null}
                            <button
                                type="button"
                                onClick={dismissCurrent}
                                className="rounded-full border-2 border-[#2b2233] px-3 py-1 text-xs focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                Fermer
                            </button>
                        </div>
                    </>
                ) : null}
            </div>

            {panelOpen ? (
                <section
                    id={panelId}
                    aria-label="Réglages de Kairo"
                    className="w-64 rounded-2xl border-[3px] border-[#2b2233] bg-[#fbf6ea] p-4 text-sm shadow-[4px_4px_0_#2b2233]"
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
                    className={`flex items-center justify-center border-[3px] border-[#2b2233] bg-[#e9c46a] font-bold shadow-[3px_3px_0_#2b2233] ${
                        settings.collapsed
                            ? 'size-10 rounded-full text-xs'
                            : 'h-20 w-16 rounded-[40%_40%_30%_30%] text-sm'
                    } ${muted ? 'opacity-50 grayscale' : ''}`}
                >
                    <span aria-hidden="true">{FACES[mood]}</span>
                </div>
            </div>
        </aside>
    );
}
