import erasContent from '../../../content/eras.json';

/** Les 4 époques (eras.json, FND-01), pour l'étiquette, le menu et le cadran. */
export type MenuEra = {
    id: number;
    name: string;
    start_year: number;
    end_year: number;
};

export const ERAS: MenuEra[] = erasContent.eras;

export function eraOf(year: number): MenuEra {
    return (
        ERAS.find((era) => year >= era.start_year && year <= era.end_year) ??
        ERAS[ERAS.length - 1]
    );
}
