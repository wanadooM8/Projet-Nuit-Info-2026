import { useEffect, useRef } from 'react';

/**
 * Bus d'événements du musée — contrat SPEC.md § 9.5.
 *
 * Les pistes (mascotte, menu, couloir…) communiquent par ce bus pour ne pas
 * dépendre du code des autres. Toute modification de `MuseumEvents` doit être
 * reportée dans SPEC.md § 9.5.
 */

export type MascotMood =
    | 'neutral'
    | 'happy'
    | 'teasing'
    | 'sly'
    | 'menacing'
    | 'glitch';

export type MuseumEvents = {
    'museum:room-entered': { year: number; era: number };
    'museum:era-changed': { from: number; to: number };
    'museum:travel': { from: number; to: number };
    'museum:exhibit-opened': { year: number };
    'user:idle': { seconds: number };
    'app:error': {
        kind: 'not-found' | 'network' | 'server' | 'validation';
        message?: string;
    };
    'app:success': { kind: 'vote' | 'purchase'; detail?: string };
    'mascot:say': {
        text: string;
        mood?: MascotMood;
        priority?: 'low' | 'high';
    };
    'finale:start': Record<string, never>;
    'finale:end': { outcome: 'human' | 'skipped' };
};

export type MuseumEventName = keyof MuseumEvents;

type Listener<Name extends MuseumEventName> = (
    payload: MuseumEvents[Name],
) => void;

const listeners = new Map<MuseumEventName, Set<Listener<MuseumEventName>>>();

/** Diffuse un événement à tous les abonnés. */
export function emit<Name extends MuseumEventName>(
    name: Name,
    payload: MuseumEvents[Name],
): void {
    listeners.get(name)?.forEach((listener) => {
        listener(payload);
    });
}

/** S'abonne à un événement ; renvoie la fonction de désabonnement. */
export function on<Name extends MuseumEventName>(
    name: Name,
    listener: Listener<Name>,
): () => void {
    const set = listeners.get(name) ?? new Set();
    set.add(listener as Listener<MuseumEventName>);
    listeners.set(name, set);

    return () => {
        set.delete(listener as Listener<MuseumEventName>);
    };
}

/** Hook React : s'abonne pendant la vie du composant (toujours le dernier callback). */
export function useMuseumEvent<Name extends MuseumEventName>(
    name: Name,
    listener: Listener<Name>,
): void {
    const latest = useRef(listener);

    useEffect(() => {
        latest.current = listener;
    });

    useEffect(
        () =>
            on(name, (payload) => {
                latest.current(payload);
            }),
        [name],
    );
}
