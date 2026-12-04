/**
 * Malice progressive de Kairo — MAS-03 (SPEC.md § 4 et § 6).
 *
 * Le niveau 0–5 vient de la table `malice` d'`eras.json` (une seule source,
 * lue aussi par PHP). Il règle :
 * - la corruption du dessin (`MascotArt`, de 0 à 1) ;
 * - la variable CSS `--glitch` (0 à 1) et l'attribut `data-malice` posés sur
 *   `<html>`, que les décors peuvent lire pour faire « clocher » un détail ;
 * - les petits mensonges sur les objets, dès le niveau 3, toujours avoués.
 *
 * La malice ne touche jamais l'aide, les réglages ni l'accessibilité.
 */

import erasContent from '../../../content/eras.json';

export type MaliceLevel = 0 | 1 | 2 | 3 | 4 | 5;

const FIRST_YEAR = 2006;
const LAST_YEAR = 2046;

const MALICE_TABLE = erasContent.malice as Record<string, number>;

/** Niveau de malice de l'année affichée (0 hors table). */
export function maliceForYear(year: number): MaliceLevel {
    const clamped = Math.min(LAST_YEAR, Math.max(FIRST_YEAR, year));
    const level = MALICE_TABLE[String(clamped)] ?? 0;

    return Math.min(5, Math.max(0, Math.round(level))) as MaliceLevel;
}

/** Corruption du dessin : sable doré → rouge, écran fissuré (> 0,33) puis glitché (> 0,66). */
const CORRUPTION: Record<MaliceLevel, number> = {
    0: 0,
    1: 0.12,
    2: 0.3,
    3: 0.5,
    4: 0.75,
    5: 1,
};

export function corruptionForMalice(level: MaliceLevel): number {
    return CORRUPTION[level];
}

/** Intensité des détails qui « clochent » dans le décor (design.md § 5) : rien avant 2026. */
export function glitchForMalice(level: MaliceLevel): number {
    return level < 2 ? 0 : (level - 1) / 4;
}

/** Pose `--glitch` et `data-malice` sur la racine du document. */
export function applyMalice(
    level: MaliceLevel,
    root: HTMLElement | null = typeof document === 'undefined'
        ? null
        : document.documentElement,
): void {
    if (!root) {
        return;
    }

    root.style.setProperty('--glitch', String(glitchForMalice(level)));
    root.dataset.malice = String(level);
}

/**
 * Mensonges « pour ton bien » (niveau ≥ 3), écrits à l'avance (SPEC.md § 9.8).
 * Ils ne portent que sur les objets exposés, jamais sur une aide ou un réglage.
 */
const LIES: Record<3 | 4 | 5, string[]> = {
    3: [
        '{title} ? C’est moi qui l’ai soufflé à ses inventeurs. Ils ne s’en souviennent pas.',
        'Petit secret : {title} devait sortir en 1996. Les humains ont pris du retard.',
    ],
    4: [
        '{title} a été voté à l’unanimité. Par moi. J’étais le seul votant.',
        'Les archives sont formelles : {title}, c’était mon idée depuis le début.',
    ],
    5: [
        '{title} n’a jamais existé sans moi. Vérifie, si tu oses.',
        'En {year}, tout le monde me remerciait pour {title}. Tout le monde.',
    ],
};

const CONFESSIONS: string[] = [
    '…Pour {title}, je plaisante. Quoique.',
    '…Bon, pour {title}, j’ai un peu arrangé l’histoire. La fiche dit vrai.',
    '…{title} ? Je bluffais. Les sources de la fiche, elles, ne mentent pas.',
];

export type MaliceLie = { lie: string; confession: string };

function fill(template: string, year: number, title: string): string {
    return template
        .replace(/\{year\}/g, String(year))
        .replace(/\{title\}/g, title);
}

/**
 * Mensonge à dire en entrant dans la salle `year`, avec son aveu, ou `null`.
 * Déterministe : une salle sur deux dès le niveau 3, même phrase à chaque fois.
 */
export function lieForRoom(year: number, title: string): MaliceLie | null {
    const level = maliceForYear(year);

    if (level < 3 || year % 2 !== 0 || title === '') {
        return null;
    }

    const lies = LIES[level as 3 | 4 | 5];
    const pick = Math.floor(year / 2);

    return {
        lie: fill(lies[pick % lies.length], year, title),
        confession: fill(CONFESSIONS[pick % CONFESSIONS.length], year, title),
    };
}
