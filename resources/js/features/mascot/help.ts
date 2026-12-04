/**
 * Kairo réellement utile — MAS-04 (défi CESI, SPEC.md § 6).
 *
 * Quatre aides concrètes, chacune avec un bouton dans la bulle :
 * 1. première visite : les gestes (← →, glisser, molette) → « Avancer d'une année » ;
 * 2. après 3 salles visitées : le menu des années → « Ouvrir le menu » ;
 * 3. inactivité (45 s) : une salle jamais visitée (suivi localStorage) → « Aller en {year} » ;
 * 4. erreur : page introuvable → « Retour en 2026 » ; réseau → « Réessayer ».
 *
 * Les textes viennent de lines.json (contextes help.* et error.*), au niveau de
 * malice de l'année : le ton change, l'aide reste juste (SPEC.md § 6).
 */

import { router } from '@inertiajs/react';
import { say } from '@/components/mascot/store';
import { emit, on } from '@/lib/events';
import { year as museumYear } from '@/routes/museum';
import { loadedMascotLines } from './lines';
import { maliceForYear } from './malice';

const FIRST_YEAR = 2006;
const LAST_YEAR = 2046;
const ARRIVAL_YEAR = 2026;
const IDLE_MS = 45_000;
const GESTURES_DELAY_MS = 1_500;
const ROOMS_BEFORE_MENU_HINT = 3;

const VISITED_KEY = 'kairo:visites';
const GESTURES_KEY = 'kairo:aide-gestes';
const MENU_KEY = 'kairo:aide-menu';

function readStorage(storage: () => Storage, key: string): string | null {
    try {
        return storage().getItem(key);
    } catch {
        return null;
    }
}

function writeStorage(
    storage: () => Storage,
    key: string,
    value: string,
): void {
    try {
        storage().setItem(key, value);
    } catch {
        // stockage indisponible (navigation privée) : l'aide se répétera, sans gravité
    }
}

const local = () => window.localStorage;
const session = () => window.sessionStorage;

export function loadVisitedYears(): Set<number> {
    try {
        const parsed: unknown = JSON.parse(
            readStorage(local, VISITED_KEY) ?? '[]',
        );

        return new Set(
            Array.isArray(parsed)
                ? parsed.filter((year): year is number =>
                      Number.isInteger(year),
                  )
                : [],
        );
    } catch {
        return new Set();
    }
}

/** Année non visitée la plus proche de `year` (à égalité, la plus ancienne), ou `null`. */
export function nearestUnvisited(
    year: number,
    visited: Set<number>,
): number | null {
    for (let distance = 1; distance <= LAST_YEAR - FIRST_YEAR; distance++) {
        for (const candidate of [year - distance, year + distance]) {
            if (
                candidate >= FIRST_YEAR &&
                candidate <= LAST_YEAR &&
                !visited.has(candidate)
            ) {
                return candidate;
            }
        }
    }

    return null;
}

/** Réplique d'aide au niveau de malice de l'année, `{year}` remplacé. */
export function helpLine(context: string, year: number, target = year): string {
    const contexts = (loadedMascotLines()?.contexts ?? {}) as Record<
        string,
        Record<string, unknown[]>
    >;
    const byLevel = contexts[context] ?? {};
    const lines = byLevel[String(maliceForYear(year))] ?? byLevel['0'] ?? [];
    const first = lines[0];

    return (typeof first === 'string' ? first : '').replace(
        /\{year\}/g,
        String(target),
    );
}

/** Fait parler Kairo, sauf si les répliques ne sont pas encore chargées. */
function sayHelp(message: Parameters<typeof say>[0]): void {
    if (message.text !== '') {
        say(message);
    }
}

function travel(from: number, to: number): void {
    if (document.querySelector('.corridor')) {
        emit('museum:travel', { from, to });

        return;
    }

    router.visit(museumYear(to).url);
}

function openYearMenu(): void {
    document
        .querySelector<HTMLButtonElement>(
            'nav[aria-label="Époques et années"] button[aria-expanded="false"]',
        )
        ?.click();
}

/**
 * Branche les aides sur le bus d'événements et l'activité de l'utilisateur.
 * Renvoie la fonction qui les débranche.
 */
export function startMascotHelp(
    initialYear: number = ARRIVAL_YEAR,
): () => void {
    let year = initialYear;
    let idleTimer: number | undefined;
    let gesturesTimer: number | undefined;
    const visited = loadVisitedYears();
    const roomsThisVisit = new Set<number>();

    const scheduleIdle = () => {
        window.clearTimeout(idleTimer);
        idleTimer = window.setTimeout(() => {
            const target = nearestUnvisited(year, visited);

            if (target !== null) {
                sayHelp({
                    text: helpLine('help.unvisited', year, target),
                    mood: 'happy',
                    priority: 'high',
                    action: {
                        label: `Aller en ${target}`,
                        run: () => {
                            travel(year, target);
                        },
                    },
                });
            }
        }, IDLE_MS);
    };

    const stopRoom = on('museum:room-entered', (payload) => {
        year = payload.year;
        visited.add(year);
        roomsThisVisit.add(year);
        writeStorage(local, VISITED_KEY, JSON.stringify([...visited]));
        scheduleIdle();

        if (readStorage(local, GESTURES_KEY) === null) {
            writeStorage(local, GESTURES_KEY, 'vue');
            gesturesTimer = window.setTimeout(() => {
                const next = year < LAST_YEAR ? year + 1 : year - 1;

                sayHelp({
                    text: helpLine('help.gestures', year),
                    priority: 'high',
                    action: {
                        label:
                            next > year
                                ? "Avancer d'une année"
                                : "Reculer d'une année",
                        run: () => {
                            travel(year, next);
                        },
                    },
                });
            }, GESTURES_DELAY_MS);

            return;
        }

        if (
            roomsThisVisit.size === ROOMS_BEFORE_MENU_HINT &&
            readStorage(session, MENU_KEY) === null
        ) {
            writeStorage(session, MENU_KEY, 'vue');
            sayHelp({
                text: helpLine('help.menu', year),
                priority: 'high',
                action: { label: 'Ouvrir le menu', run: openYearMenu },
            });
        }
    });

    const stopError = on('app:error', ({ kind }) => {
        if (kind === 'not-found') {
            sayHelp({
                text: helpLine('error.not-found', year),
                priority: 'high',
                action: {
                    label: `Retour en ${ARRIVAL_YEAR}`,
                    run: () => {
                        travel(year, ARRIVAL_YEAR);
                    },
                },
            });
        } else if (kind === 'network') {
            sayHelp({
                text: helpLine('error.network', year),
                priority: 'high',
                action: {
                    label: 'Réessayer',
                    run: () => {
                        window.location.reload();
                    },
                },
            });
        }
    });

    const activity = ['keydown', 'pointerdown', 'wheel', 'touchstart'] as const;
    activity.forEach((name) => {
        window.addEventListener(name, scheduleIdle, { passive: true });
    });
    scheduleIdle();

    return () => {
        window.clearTimeout(idleTimer);
        window.clearTimeout(gesturesTimer);
        stopRoom();
        stopError();
        activity.forEach((name) => {
            window.removeEventListener(name, scheduleIdle);
        });
    };
}
