/**
 * Répliques de Kairo (lines.json, 30 Ko) chargées à la demande — GRN-02.
 * Elles ne pèsent plus dans le bundle commun à toutes les pages : un seul
 * chunk, téléchargé juste après le premier affichage, puis gardé en mémoire.
 */

import type { MascotLines } from './engine';

let loaded: MascotLines | null = null;
let pending: Promise<MascotLines> | null = null;

export function loadMascotLines(): Promise<MascotLines> {
    pending ??= import('../../../content/mascot/lines.json').then((module) => {
        loaded = module.default as unknown as MascotLines;

        return loaded;
    });

    return pending;
}

/** Les répliques si elles sont déjà là (sinon `null`) : pour les aides, qui parlent plus tard. */
export function loadedMascotLines(): MascotLines | null {
    return loaded;
}
