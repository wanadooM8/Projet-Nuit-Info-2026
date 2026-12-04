import { useSyncExternalStore } from 'react';

/**
 * Taille de cadre choisie, partagée entre les sections de la fiche technique
 * (géométrie, poids, stock) : on la choisit une fois, tout l'atelier suit.
 */
let currentSize = 'M';
const listeners = new Set<() => void>();

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getSnapshot(): string {
    return currentSize;
}

export function setFrameSize(size: string): void {
    if (size === currentSize) {
        return;
    }

    currentSize = size;
    listeners.forEach((listener) => listener());
}

export function useFrameSize(): [string, (size: string) => void] {
    const size = useSyncExternalStore(subscribe, getSnapshot, getSnapshot);

    return [size, setFrameSize];
}

const decimals = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });

export function formatNumber(value: number): string {
    return decimals.format(value);
}

/** Cartouche de plan : contour encre, ombre dure, fond crème (style sticker, design.md § 6). */
export const plate =
    'rounded-sm border-[3px] border-ink bg-cream shadow-[3px_3px_0_var(--ink)]';

export const focusRing =
    'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink';
