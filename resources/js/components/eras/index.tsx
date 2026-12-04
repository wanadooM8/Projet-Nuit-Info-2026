export type EraBackdropProps = {
    /** Position de défilement du couloir, en pixels (variable `--x` de design.md § 2). */
    x: number;
};

/**
 * Placeholder posé par FND-02 et monté par le layout.
 * À remplacer par : calques d'époque en parallaxe (MUS-02), qui chargeront
 * `./era-{n}/index.tsx` (MUS-03…06) par convention.
 */
export function EraBackdrop(_props: EraBackdropProps) {
    return null;
}
