import { useId } from 'react';
import { plate } from './size-store';
import type { SectionProps } from '@/components/shop/sections/types';

type ComponentsData = {
    groups: { id: string; title: string; items: string[] }[];
    benefits: { label: string; value: string }[];
};

/**
 * Nomenclature : les pièces qui comptent, en tableau sémantique. Les références
 * viennent de la fiche Decathlon (catalog.json › components) ; le détail complet
 * reste dépliable en dessous.
 */
const BILL_OF_MATERIALS: { part: string; reference: string; spec: string }[] = [
    {
        part: 'Transmission',
        reference: 'SRAM Apex 1x12, dérailleur XPLR D1',
        spec: 'plateau 40T, cassette 11/44T',
    },
    {
        part: 'Freins',
        reference: 'SRAM Apex D1 hydrauliques, flat mount',
        spec: 'disques Paceline 160 mm centerlock',
    },
    {
        part: 'Roues',
        reference: 'Jantes alu 6069, 28 rayons, tubeless ready',
        spec: '1877 g la paire, largeur interne 27 mm',
    },
    {
        part: 'Pneus',
        reference: 'Hutchinson Touareg 700x45C',
        spec: '590 g pièce, 2,5 à 3,5 bar',
    },
    {
        part: 'Tige de selle',
        reference: "B'TWIN aluminium 6061 T6",
        spec: 'Ø 27,2 mm, 300 ou 350 mm',
    },
    {
        part: 'Cadre',
        reference: 'Aluminium 6061 double épaisseur',
        spec: '1870 g, garanti à vie',
    },
    {
        part: 'Fourche',
        reference: 'Carbone, pivot aluminium',
        spec: '3 inserts latéraux',
    },
    {
        part: 'Axes',
        reference: 'Traversants M12x1,5',
        spec: '12x100 mm avant, 12x142 mm arrière',
    },
];

export default function ComponentsSection({
    data,
}: SectionProps<ComponentsData>) {
    const titleId = useId();

    return (
        <section
            aria-labelledby={titleId}
            className={`grid gap-3 p-4 ${plate}`}
        >
            <h2 id={titleId} className="text-xl font-semibold">
                Nomenclature
            </h2>
            <div className="overflow-x-auto">
                <table className="w-full border-collapse text-left text-sm tabular-nums">
                    <caption className="sr-only">
                        Composants du vélo, référence et cote
                    </caption>
                    <thead>
                        <tr className="border-b-[3px] border-ink">
                            <th scope="col" className="py-1 pr-3">
                                Organe
                            </th>
                            <th scope="col" className="py-1 pr-3">
                                Référence
                            </th>
                            <th scope="col" className="py-1">
                                Cote
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {BILL_OF_MATERIALS.map((row) => (
                            <tr
                                key={row.part}
                                className="border-b-2 border-dashed border-ink"
                            >
                                <th
                                    scope="row"
                                    className="py-1 pr-3 font-semibold"
                                >
                                    {row.part}
                                </th>
                                <td className="py-1 pr-3">{row.reference}</td>
                                <td className="py-1">{row.spec}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {data.groups.map((group) => (
                <details key={group.id} className="text-sm">
                    <summary className="cursor-pointer font-semibold">
                        {group.title}
                    </summary>
                    <ul className="mt-1 grid gap-0.5 pl-4">
                        {group.items.map((item) => (
                            <li key={item}>{item}</li>
                        ))}
                    </ul>
                </details>
            ))}
        </section>
    );
}
