import { Head } from '@inertiajs/react';

type CorridorProps = {
    currentYear: number;
};

/** Placeholder FND-02 — le couloir est construit par MUS-01. */
export default function Corridor({ currentYear }: CorridorProps) {
    return (
        <>
            <Head title={`Salle ${currentYear}`} />
            <section className="flex min-h-dvh flex-col items-center justify-center gap-2 p-6 text-center">
                <p className="text-sm tracking-widest uppercase">
                    Le Musée des Réussites
                </p>
                <h1 className="text-5xl font-bold">{currentYear}</h1>
                <p>Le couloir du musée arrive bientôt.</p>
            </section>
        </>
    );
}
