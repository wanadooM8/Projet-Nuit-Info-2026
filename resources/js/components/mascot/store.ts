import { useSyncExternalStore } from 'react';
import type { MascotMood } from '@/lib/events';

/**
 * Store de la mascotte Kairo (MAS-01) : réglages mémorisés + file de répliques.
 * API utilisée par le moteur MAS-02 : `say({ text, mood, priority, action })`.
 */

export const VERBOSITY_LEVELS = [
    'muette',
    'discrète',
    'normale',
    'bavarde',
] as const;
export type Verbosity = 0 | 1 | 2 | 3;

export type MascotAction = { label: string; run: () => void };

export type MascotMessage = {
    id: number;
    text: string;
    mood: MascotMood;
    priority: 'low' | 'high';
    action?: MascotAction;
};

export type MascotSettings = {
    verbosity: Verbosity;
    clippy: boolean;
    collapsed: boolean;
};

export type MascotState = {
    settings: MascotSettings;
    current: MascotMessage | null;
    queue: MascotMessage[];
};

const STORAGE_KEY = 'kairo:settings';
const DEFAULT_SETTINGS: MascotSettings = {
    verbosity: 2,
    clippy: false,
    collapsed: false,
};
/** Longueur de file au-delà de laquelle on abandonne les répliques « low ». */
const MAX_QUEUE = 4;

function loadSettings(): MascotSettings {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);

        if (!raw) {
            return DEFAULT_SETTINGS;
        }

        const parsed = JSON.parse(raw) as Partial<MascotSettings>;
        const verbosity = [0, 1, 2, 3].includes(parsed.verbosity as number)
            ? (parsed.verbosity as Verbosity)
            : DEFAULT_SETTINGS.verbosity;

        return {
            verbosity,
            clippy: parsed.clippy === true,
            collapsed: parsed.collapsed === true,
        };
    } catch {
        return DEFAULT_SETTINGS;
    }
}

function saveSettings(settings: MascotSettings): void {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(settings));
    } catch {
        // stockage indisponible (navigation privée) : réglages valables pour la session
    }
}

let state: MascotState = {
    settings: DEFAULT_SETTINGS,
    current: null,
    queue: [],
};
let hydrated = false;
let nextId = 1;
const subscribers = new Set<() => void>();

function commit(next: MascotState): void {
    state = next;
    subscribers.forEach((notify) => {
        notify();
    });
}

/** Charge les réglages du navigateur (appelé une fois, côté client). */
export function hydrateMascot(): void {
    if (hydrated || typeof window === 'undefined') {
        return;
    }

    hydrated = true;
    commit({ ...state, settings: loadSettings() });
}

export function getMascotState(): MascotState {
    return state;
}

export function subscribeMascot(notify: () => void): () => void {
    subscribers.add(notify);

    return () => {
        subscribers.delete(notify);
    };
}

export function useMascot(): MascotState {
    return useSyncExternalStore(
        subscribeMascot,
        getMascotState,
        getMascotState,
    );
}

/** La réplique est-elle autorisée par le curseur de verbosité ? */
function isAllowed(
    settings: MascotSettings,
    priority: MascotMessage['priority'],
): boolean {
    if (settings.verbosity === 0) {
        return false;
    }

    return settings.verbosity >= 2 || priority === 'high';
}

/** Fait parler Kairo (file d'attente, filtrée par les réglages). */
export function say(input: {
    text: string;
    mood?: MascotMood;
    priority?: 'low' | 'high';
    action?: MascotAction;
}): void {
    const message: MascotMessage = {
        id: nextId++,
        text: input.text,
        mood: input.mood ?? 'neutral',
        priority: input.priority ?? 'low',
        action: input.action,
    };

    if (!isAllowed(state.settings, message.priority)) {
        return;
    }

    if (message.priority === 'high') {
        commit({
            ...state,
            current: message,
            queue: state.current?.priority === 'high' ? state.queue : [],
        });

        return;
    }

    if (!state.current) {
        commit({ ...state, current: message });

        return;
    }

    if (state.queue.length < MAX_QUEUE) {
        commit({ ...state, queue: [...state.queue, message] });
    }
}

/** Ferme la bulle courante et passe à la suivante. */
export function dismissCurrent(): void {
    const [next, ...rest] = state.queue;

    commit({ ...state, current: next ?? null, queue: rest });
}

export function updateSettings(patch: Partial<MascotSettings>): void {
    const settings = { ...state.settings, ...patch };

    saveSettings(settings);

    const muted = settings.verbosity === 0;

    commit({
        ...state,
        settings,
        current: muted ? null : state.current,
        queue: muted ? [] : state.queue,
    });
}

/** Durée d'affichage d'une bulle (ms) ; `null` = reste jusqu'à fermeture. */
export function displayDuration(
    message: MascotMessage,
    settings: MascotSettings,
): number | null {
    if (settings.clippy || message.action) {
        return null;
    }

    const base = 4000 + message.text.length * 45;

    return settings.verbosity === 3 ? Math.round(base * 0.8) : base;
}
