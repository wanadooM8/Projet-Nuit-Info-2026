/**
 * Vérification des réponses de la finale (MAS-05) : tolérante aux accents,
 * à la casse, à la ponctuation et aux articles (« la planète Mars » = « mars »).
 */

const FILLER_WORDS = new Set([
    'le',
    'la',
    'les',
    'l',
    'un',
    'une',
    'des',
    'de',
    'du',
    'sur',
    'en',
]);

export function normalizeAnswer(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, ' ')
        .split(' ')
        .filter((word) => word !== '' && !FILLER_WORDS.has(word))
        .join(' ');
}

/** Vrai si la saisie correspond à une réponse admise (ou la contient). */
export function isCorrectAnswer(input: string, answers: string[]): boolean {
    const given = normalizeAnswer(input);

    if (given === '') {
        return false;
    }

    return answers.some((answer) => {
        const expected = normalizeAnswer(answer);

        return (
            expected !== '' &&
            (given === expected || ` ${given} `.includes(` ${expected} `))
        );
    });
}
