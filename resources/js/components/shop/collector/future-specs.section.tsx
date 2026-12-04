import { useId } from 'react';
import { MascotArt } from '@/components/mascot-art';
import { useReader } from '@/components/shop/sections/reader-context';
import type { SectionProps } from '@/components/shop/sections/types';

type FutureSpecsData = {
    specs: Array<{ label: string; value: string }>;
    kairo: string;
};

/**
 * Fiche technique « du futur » (SHP-08, profil futuristic) : une salle blanche cerclée
 * d'or et de vert (époque 4), et Kairo qui glisse sa remarque, déjà un peu malicieux.
 * En lecture épurée, la remarque de Kairo s'efface.
 */
export default function FutureSpecsSection({
    product,
    data,
}: SectionProps<FutureSpecsData>) {
    const uid = useId();
    const titleId = `${uid}-titre`;
    const { calm } = useReader();

    return (
        <section
            aria-labelledby={titleId}
            className="rounded-md border-[3px] border-ink bg-cream p-5 text-ink shadow-[4px_4px_0_var(--ink)]"
        >
            <p className="text-sm font-semibold text-era-strong">
                Objet imaginé · fiche de l'époque {product.era}
            </p>
            <h2 id={titleId} className="text-xl font-semibold">
                Spécifications du futur
            </h2>

            <dl className="mt-4 grid gap-3 sm:grid-cols-2">
                {data.specs.map((spec) => (
                    <div
                        key={spec.label}
                        className="rounded-md border-[3px] border-era-strong bg-era-wall px-5 py-3"
                    >
                        <dt className="text-sm">{spec.label}</dt>
                        <dd className="font-semibold">{spec.value}</dd>
                    </div>
                ))}
            </dl>

            <p className="mt-4 text-sm">
                Cet objet n'existe pas encore : les chiffres viennent du récit
                du musée, pas d'un laboratoire.
            </p>

            {calm ? null : (
                <figure className="mt-4 flex items-end gap-3">
                    <MascotArt mood="sly" corruption={0.4} size={44} />
                    <figcaption className="rounded-md border-2 border-ink bg-cream px-3 py-2">
                        <span className="sr-only">Kairo : </span>
                        {data.kairo}
                    </figcaption>
                </figure>
            )}
        </section>
    );
}
