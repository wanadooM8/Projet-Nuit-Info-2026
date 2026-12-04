/**
 * Mémoire de l'intro (MUS-12) : vue ou non, et ce que le visiteur a tapé
 * (`{prompt}` des répliques de Kairo, SPEC.md § 9.6).
 */

const SEEN_KEY = 'musee:intro-vue';
const PROMPT_KEY = 'musee:intro-prompt';

/** Longueur maximale gardée : la réplique de Kairo reste ≤ 140 caractères. */
export const PROMPT_MAX_LENGTH = 40;

/** Paramètre d'URL qui rejoue l'intro (lien « Revoir l'intro » de /aide). */
export const REPLAY_PARAM = 'intro';

function read(key: string): string | null {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

function write(key: string, value: string): void {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // stockage indisponible : l'intro sera rejouée à la prochaine visite
    }
}

export function hasSeenIntro(): boolean {
    return read(SEEN_KEY) === '1';
}

/** Ce que le visiteur a tapé dans le prompt ('' s'il a sauté l'intro). */
export function getIntroPrompt(): string {
    return read(PROMPT_KEY) ?? '';
}

export function rememberIntro(prompt: string): void {
    write(SEEN_KEY, '1');

    if (prompt !== '') {
        write(PROMPT_KEY, prompt);
    }
}

export function cleanPrompt(raw: string): string {
    return raw.replace(/\s+/g, ' ').trim().slice(0, PROMPT_MAX_LENGTH);
}
