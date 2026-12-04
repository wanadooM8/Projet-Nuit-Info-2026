import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useId, useRef, useState } from 'react';
import type { FormEvent, KeyboardEvent } from 'react';
import { emit } from '@/lib/events';
import {
    cleanPrompt,
    hasSeenIntro,
    PROMPT_MAX_LENGTH,
    rememberIntro,
    REPLAY_PARAM,
} from './storage';
import './intro.css';
import { loadMascotLines, loadedMascotLines } from '@/features/mascot/lines';

export { getIntroPrompt } from './storage';

/**
 * Intro « le prompt de l'IA obscure » (MUS-12, SPEC.md § 1).
 *
 * À la première visite de `/` (ou avec `/?intro=1`), le visiteur tape n'importe
 * quoi dans le prompt d'une IA sans nom ⇒ la réponse se corrompt (glitch) ⇒
 * il arrive dans le couloir, en 2026, où Kairo l'accueille. Sautable à tout
 * moment (bouton ou Échap), jouée une seule fois (localStorage).
 */

type Phase = 'prompt' | 'glitch' | 'arrive' | 'done';

const ARRIVAL_MALICE = '2';
const GLITCH_STEPS = 12;
const GLITCH_STEP_MS = 75;
const ARRIVE_MS = 500;
const NOISE = '#%&*@!?/<>=+01';
const CORRIDOR_KEYS = new Set(['ArrowLeft', 'ArrowRight', 'm', 'M']);

/** Répliques d'accueil, lues dans lines.json chargé en différé (GRN-02). */
function firstVisitLines(): Record<string, string[]> | undefined {
    const lines = loadedMascotLines() as {
        contexts: Record<string, Record<string, string[]>>;
    } | null;

    return lines?.contexts['first-visit'];
}

function prefersReducedMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function shouldPlay(url: string): boolean {
    const [path, query = ''] = url.split('?');

    if (path !== '/') {
        return false;
    }

    return new URLSearchParams(query).has(REPLAY_PARAM) || !hasSeenIntro();
}

/** Réplique d'accueil de Kairo : celle qui reprend le prompt s'il y en a un. */
function welcomeLine(prompt: string): string {
    const all = Object.values(firstVisitLines() ?? {}).flat();
    const withPrompt = all.find((line) => line.includes('{prompt}'));

    if (prompt !== '' && withPrompt) {
        return withPrompt.replace(/\{prompt\}/g, prompt);
    }

    return (
        firstVisitLines()?.[ARRIVAL_MALICE]?.[0] ??
        'Bienvenue en 2026. ← → pour avancer.'
    );
}

/** Remplace une part croissante des lettres par du bruit. */
function corrupt(text: string, ratio: number): string {
    return Array.from(text, (char, k) =>
        char !== ' ' && (k * 7919) % 100 < ratio * 100
            ? NOISE[(k + Math.round(ratio * 10)) % NOISE.length]
            : char,
    ).join('');
}

export default function Intro() {
    const { url } = usePage();
    const [phase, setPhase] = useState<Phase>('done');
    const [value, setValue] = useState('');
    const [echo, setEcho] = useState('');
    const input = useRef<HTMLInputElement>(null);
    const timers = useRef<number[]>([]);
    const dialog = useRef<HTMLDivElement>(null);
    const startUrl = useRef(url);
    const titleId = useId();
    const noteId = useId();

    useEffect(() => {
        void loadMascotLines();
    }, []);

    useEffect(() => {
        // L'intro ne se décide qu'à l'arrivée sur la page.
        if (shouldPlay(startUrl.current)) {
            setPhase('prompt');
        }
    }, []);

    useEffect(() => {
        if (phase === 'prompt') {
            input.current?.focus();
        }
    }, [phase]);

    useEffect(
        () => () => {
            timers.current.forEach((timer) => window.clearTimeout(timer));
        },
        [],
    );

    const later = (ms: number, run: () => void) => {
        timers.current.push(window.setTimeout(run, ms));
    };

    const finish = useCallback((prompt: string) => {
        timers.current.forEach((timer) => window.clearTimeout(timer));
        timers.current = [];
        rememberIntro(prompt);
        setPhase('done');
        document
            .querySelector<HTMLElement>('.corridor .view')
            ?.focus({ preventScroll: true });
        emit('mascot:say', {
            text: welcomeLine(prompt),
            mood: 'teasing',
            priority: 'high',
        });
    }, []);

    const arrive = (prompt: string) => {
        setPhase('arrive');
        later(prefersReducedMotion() ? 200 : ARRIVE_MS, () => finish(prompt));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const prompt = cleanPrompt(value);
        const shown = prompt === '' ? '…' : prompt;

        setPhase('glitch');
        setEcho(shown);

        if (prefersReducedMotion()) {
            setEcho('Projection : 2026.');
            later(700, () => arrive(prompt));

            return;
        }

        for (let step = 1; step <= GLITCH_STEPS; step++) {
            later(step * GLITCH_STEP_MS, () =>
                setEcho(corrupt(shown, step / GLITCH_STEPS)),
            );
        }

        later((GLITCH_STEPS + 2) * GLITCH_STEP_MS, () => {
            setEcho('Projection : 2026.');
        });
        later((GLITCH_STEPS + 10) * GLITCH_STEP_MS, () => arrive(prompt));
    };

    const onKeyDown = (event: KeyboardEvent) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            finish(cleanPrompt(value));

            return;
        }

        // Le couloir, en dessous, ne doit pas bouger pendant l'intro.
        if (CORRIDOR_KEYS.has(event.key)) {
            event.stopPropagation();
        }

        if (event.key === 'Tab') {
            const focusables = Array.from(
                dialog.current?.querySelectorAll<HTMLElement>(
                    'button, input',
                ) ?? [],
            );
            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }
    };

    if (phase === 'done') {
        return null;
    }

    return (
        <div
            ref={dialog}
            className="intro"
            data-phase={phase}
            role="dialog"
            aria-modal="true"
            aria-labelledby={titleId}
            aria-describedby={noteId}
            onKeyDown={onKeyDown}
        >
            <button
                type="button"
                className="intro-skip"
                onClick={() => finish(cleanPrompt(value))}
            >
                Passer l'intro (Échap)
            </button>

            <div
                className={`intro-screen${phase === 'glitch' ? ' era-glitch' : ''}`}
            >
                <h1 id={titleId} className="intro-title">
                    Une IA sans nom attend votre question.
                </h1>
                <p id={noteId} className="intro-note">
                    Écrivez ce que vous voulez, puis Entrée.
                </p>

                {phase === 'prompt' ? (
                    <form className="intro-form" onSubmit={submit}>
                        <label
                            htmlFor={`${titleId}-prompt`}
                            className="sr-only"
                        >
                            Votre question à l'IA
                        </label>
                        <input
                            ref={input}
                            id={`${titleId}-prompt`}
                            className="intro-input"
                            type="text"
                            autoComplete="off"
                            maxLength={PROMPT_MAX_LENGTH * 2}
                            placeholder="Tapez n'importe quoi…"
                            value={value}
                            onChange={(event) => setValue(event.target.value)}
                        />
                        <button type="submit" className="intro-send">
                            Envoyer
                        </button>
                    </form>
                ) : (
                    <>
                        <p className="intro-echo" aria-hidden="true">
                            {echo}
                        </p>
                        <p className="sr-only" role="status">
                            Projection vers 2026…
                        </p>
                    </>
                )}
            </div>
        </div>
    );
}
