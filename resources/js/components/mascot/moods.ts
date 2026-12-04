import type { MaliceLevel } from '@/features/mascot/malice';
import type { MascotMood } from '@/lib/events';

/**
 * Humeur de Kairo selon le niveau de malice — MAS-03 (SPEC.md § 4).
 * 2006 serviable et content → 2026 sournois → 2046 glitché.
 */
const MOOD_BY_MALICE: Record<MaliceLevel, MascotMood> = {
    0: 'happy',
    1: 'teasing',
    2: 'sly',
    3: 'sly',
    4: 'menacing',
    5: 'glitch',
};

/** Libellés lus par les lecteurs d'écran (« Kairo, humeur … »). */
export const MOOD_LABELS: Record<MascotMood, string> = {
    neutral: 'calme',
    happy: 'content',
    teasing: 'taquin',
    sly: 'sournois',
    menacing: 'menaçant',
    glitch: 'glitché',
};

/**
 * Humeur d'une réplique. L'aide et les erreurs restent lisibles et rassurantes :
 * Kairo n'y dépasse jamais « sournois », quel que soit le niveau.
 */
export function moodForMalice(
    level: MaliceLevel,
    context: string = 'room-entered',
): MascotMood {
    const mood = MOOD_BY_MALICE[level];
    const calm = context.startsWith('help.') || context.startsWith('error.');

    if (calm && (mood === 'menacing' || mood === 'glitch')) {
        return 'sly';
    }

    return mood;
}
