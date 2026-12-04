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

export interface MascotLine {
    text: string;
    mood?: 'neutral' | 'happy' | 'teasing' | 'sly' | 'menacing' | 'glitch';
}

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
    private lastSaid: string | null = null;
    private lastSpokeAt: number = 0;
    private unsubscribes: (() => void)[] = [];

    constructor(
        lines: MascotLines,
        options: {
            settings?: Partial<MascotSettings>;
            getMalice?: GetMalice;
        } = {},
    ) {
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
        if (this.settings.verbosity === 0) {
            return;
        }

        const now = Date.now();
        const cooldown = COOLDOWN_MS[this.settings.verbosity];
        const enoughTimePassed = now - this.lastSpokeAt >= cooldown;

        if (!this.settings.clippy && !enoughTimePassed) {
            return;
        }

        const line = this.selectLine(name, payload);
        if (!line) {
            return;
        }

        const text = this.interpolate(line.text, name, payload);
        if (!text || text === this.lastSaid) {
            return;
        }

        this.lastSaid = text;
        this.lastSpokeAt = now;

        emit('mascot:say', {
            text,
            mood: line.mood,
            priority: 'low',
        });
    }

    private selectLine<Name extends MuseumEventName>(
        name: Name,
        payload: MuseumEvents[Name],
    ): MascotLine | null {
        const malice = this.getMalice(this.extractYear(payload));
        const maliceKey = String(malice);

        const contextLines = this.lines.contexts?.[name]?.[maliceKey];
        if (contextLines && contextLines.length > 0) {
            return this.pickOne(contextLines);
        }

        if (
            name === 'museum:era-changed' ||
            name === 'museum:travel' ||
            name === 'museum:exhibit-opened'
        ) {
            const roomLines =
                this.lines.contexts?.['museum:room-entered']?.[maliceKey];
            if (roomLines && roomLines.length > 0) {
                return this.pickOne(roomLines);
            }
        }

        const baseLines = this.lines.contexts?.[name]?.[String(0)];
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
        if (typeof p.from === 'number') {
            return p.from;
        }
        return 2026;
    }

    private pickOne(lines: MascotLine[]): MascotLine {
        for (const line of lines) {
            if (line.text !== this.lastSaid) {
                return line;
            }
        }
        return lines[0];
    }

    private interpolate(
        text: string,
        _name: MuseumEventName,
        payload: MuseumEvents[MuseumEventName],
    ): string {
        const p = payload as Record<string, unknown>;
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
