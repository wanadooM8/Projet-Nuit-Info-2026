/**
 * Moteur logique de la mascotte Kairo — MAS-02.
 *
 * Logique pure, sans React. S'abonne au bus d'événements (SPEC.md §9.5),
 * choisit une réplique selon le contexte + le niveau de malice (SPEC.md §9.6),
 * respecte les réglages utilisateur (muette / discrète / normale / bavarde,
 * mode Clippy) et émet `mascot:say` quand il doit parler.
 *
 * Aucune dépendance à `resources/content/mascot/lines.json` ni à
 * `resources/content/eras.json` : elles sont injectées par le constructeur,
 * ce qui rend le moteur testable isolément.
 */

import {
    emit,
    on,
    type MascotMood,
    type MuseumEventName,
    type MuseumEvents,
} from '@/lib/events';

export type { MuseumEventName, MuseumEvents } from '@/lib/events';

export type MascotVerbosity = 0 | 1 | 2 | 3;

export interface MascotSettings {
    verbosity: MascotVerbosity;
    clippy: boolean;
}

export const DEFAULT_MASCOT_SETTINGS: MascotSettings = {
    verbosity: 2,
    clippy: false,
};

export const COOLDOWN_MS: Record<MascotVerbosity, number> = {
    0: Infinity,
    1: 60_000,
    2: 30_000,
    3: 10_000,
};

/** Une réplique : texte seul (format de lines.json) ou texte + humeur imposée. */
export type MascotLine =
    | string
    | {
          text: string;
          mood?: MascotMood;
      };

export interface MascotLines {
    contexts: Record<string, Record<string, MascotLine[]>>;
    finale: {
        takeover: MascotLine[];
        questions: Array<{
            year: number;
            question: string;
            answers: string[];
            hint: string;
        }>;
        resolution: MascotLine[];
    };
    terminal: {
        greeting: Record<string, MascotLine[]>;
    };
}

export type GetMalice = (year: number) => number;

/** Contexte de lines.json (SPEC.md § 9.6) correspondant à un événement du bus. */
export function contextForEvent<Name extends MuseumEventName>(
    name: Name,
    payload: MuseumEvents[Name],
): string | null {
    const p = payload as Record<string, unknown>;

    switch (name) {
        case 'museum:room-entered':
            return 'room-entered';
        case 'museum:era-changed':
            return 'era-changed';
        case 'museum:travel':
            return 'travel';
        case 'museum:exhibit-opened':
            return 'exhibit-opened';
        case 'user:idle':
            return 'idle';
        case 'app:error':
            return `error.${String(p.kind)}`;
        case 'app:success':
            return `success.${String(p.kind)}`;
        default:
            return null;
    }
}

export interface MascotEngineOptions {
    settings?: Partial<MascotSettings>;
    getMalice?: GetMalice;
    /** Titre de l'objet d'une année, pour `{title}`. */
    getTitle?: (year: number) => string;
    /** Humeur par défaut d'une réplique selon la malice et le contexte (MAS-03). */
    getMood?: (malice: number, context: string) => MascotMood;
    /** Mensonge + aveu à dire en entrant dans une salle (MAS-03, niveau ≥ 3). */
    getLie?: (
        year: number,
        title: string,
    ) => { lie: string; confession: string } | null;
}

/**
 * Moteur de contexte de la mascotte.
 *
 * Exemple :
 * ```ts
 * const engine = new MascotEngine(lines, { getMalice: (y) => y >= 2046 ? 5 : 0 });
 * engine.subscribe(); // commence à écouter le bus
 * engine.say('museum:room-entered', { year: 2012, era: 1 });
 * ```
 */
export class MascotEngine {
    private settings: MascotSettings;
    private lines: MascotLines;
    private getMalice: GetMalice;
    private options: MascotEngineOptions;
    /** Année de la salle courante (les autres événements n'en portent pas toujours). */
    private currentYear = 2026;
    private lastSaid: string | null = null;
    private lastSpokeAt: number = 0;
    private unsubscribes: (() => void)[] = [];

    constructor(lines: MascotLines, options: MascotEngineOptions = {}) {
        this.options = options;
        this.settings = { ...DEFAULT_MASCOT_SETTINGS, ...options.settings };
        this.lines = lines;
        this.getMalice = options.getMalice ?? (() => 0);
    }

    updateSettings(partial: Partial<MascotSettings>): void {
        this.settings = { ...this.settings, ...partial };
    }

    subscribe(): void {
        const events: MuseumEventName[] = [
            'museum:room-entered',
            'museum:era-changed',
            'museum:travel',
            'museum:exhibit-opened',
            'user:idle',
            'app:error',
            'app:success',
            'finale:start',
            'finale:end',
        ];

        for (const name of events) {
            this.unsubscribes.push(
                on(name, (payload) => this.handleEvent(name, payload)),
            );
        }
    }

    unsubscribe(): void {
        for (const unsubscribe of this.unsubscribes) {
            unsubscribe();
        }
        this.unsubscribes = [];
    }

    say(
        context: MuseumEventName,
        payload: MuseumEvents[MuseumEventName],
    ): void {
        this.handleEvent(context, payload);
    }

    getSettings(): MascotSettings {
        return { ...this.settings };
    }

    getLastSaid(): string | null {
        return this.lastSaid;
    }

    private handleEvent<Name extends MuseumEventName>(
        name: Name,
        payload: MuseumEvents[Name],
    ): void {
        const p = payload as Record<string, unknown>;

        if (name === 'museum:room-entered' && typeof p.year === 'number') {
            this.currentYear = p.year;
        }

        if (this.settings.verbosity === 0) {
            return;
        }

        const now = Date.now();
        const cooldown = COOLDOWN_MS[this.settings.verbosity];
        const enoughTimePassed = now - this.lastSpokeAt >= cooldown;

        if (!this.settings.clippy && !enoughTimePassed) {
            return;
        }

        const context = contextForEvent(name, payload);
        if (!context) {
            return;
        }

        const year = this.extractYear(payload);
        const malice = this.getMalice(year);
        const title = this.options.getTitle?.(year) ?? '';

        if (name === 'museum:room-entered') {
            const lie = this.options.getLie?.(year, title) ?? null;

            if (lie) {
                this.speak(lie.lie, this.moodFor(malice, context), now);
                emit('mascot:say', {
                    text: lie.confession,
                    mood: 'teasing',
                    priority: 'low',
                });

                return;
            }
        }

        const line = this.selectLine(context, malice);
        if (!line) {
            return;
        }

        const text = this.interpolate(
            typeof line === 'string' ? line : line.text,
            { ...p, year, title },
        );
        if (!text || text === this.lastSaid) {
            return;
        }

        const mood =
            typeof line === 'string' || !line.mood
                ? this.moodFor(malice, context)
                : line.mood;

        this.speak(text, mood, now);
    }

    private speak(text: string, mood: MascotMood, now: number): void {
        this.lastSaid = text;
        this.lastSpokeAt = now;

        emit('mascot:say', { text, mood, priority: 'low' });
    }

    private moodFor(malice: number, context: string): MascotMood {
        return this.options.getMood?.(malice, context) ?? 'neutral';
    }

    private selectLine(context: string, malice: number): MascotLine | null {
        const maliceKey = String(malice);

        const contextLines = this.lines.contexts?.[context]?.[maliceKey];
        if (contextLines && contextLines.length > 0) {
            return this.pickOne(contextLines);
        }

        if (
            context === 'era-changed' ||
            context === 'travel' ||
            context === 'exhibit-opened'
        ) {
            const roomLines =
                this.lines.contexts?.['room-entered']?.[maliceKey];
            if (roomLines && roomLines.length > 0) {
                return this.pickOne(roomLines);
            }
        }

        const baseLines = this.lines.contexts?.[context]?.['0'];
        if (baseLines && baseLines.length > 0) {
            return this.pickOne(baseLines);
        }

        return null;
    }

    private extractYear(payload: MuseumEvents[MuseumEventName]): number {
        const p = payload as Record<string, unknown>;
        if (typeof p.year === 'number') {
            return p.year;
        }
        return this.currentYear;
    }

    /** Une réplique au hasard parmi celles qui ne répètent pas la précédente. */
    private pickOne(lines: MascotLine[]): MascotLine {
        const fresh = lines.filter(
            (line) =>
                (typeof line === 'string' ? line : line.text) !== this.lastSaid,
        );
        const pool = fresh.length > 0 ? fresh : lines;

        return pool[Math.floor(Math.random() * pool.length)];
    }

    private interpolate(text: string, p: Record<string, unknown>): string {
        const field = (key: string): string => {
            const value = p[key];

            return typeof value === 'string' || typeof value === 'number'
                ? String(value)
                : '';
        };

        return text
            .replace(/\{year\}/g, field('year'))
            .replace(/\{title\}/g, field('title'))
            .replace(/\{prompt\}/g, field('prompt'));
    }
}
