import type { ReactNode } from 'react';

/** Cadre sticker commun aux sections « quotidien » : court, une colonne, un titre parlant. */
export function SectionBox({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section
            aria-labelledby={id}
            className="rounded-md border-[3px] border-ink bg-cream p-5 text-ink shadow-[4px_4px_0_var(--ink)]"
        >
            <h2 id={id} className="text-xl font-semibold">
                {title}
            </h2>
            <div className="mt-3">{children}</div>
        </section>
    );
}
