import { useId } from 'react';
import type { SectionProps } from '@/components/shop/sections/types';
import { SectionBox } from './section-box';

type ClimateData = {
    unit: string;
    total: number;
    breakdown: Array<{ id: string; label: string; value: number }>;
    note: string;
};

/** Voiture thermique : 0,218 kg CO2e par km (ADEME, impactco2.fr, « Transport »). */
const CAR_KG_PER_KM = 0.218;

const kg = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 3 });

/** Impact climat réel du lot (flux Decathlon), découpé en barres et ramené à des km en voiture. */
export default function ClimateSection({ data }: SectionProps<ClimateData>) {
    const uid = useId();
    const detailed = data.breakdown.filter((step) => step.value > 0);
    const rest =
        data.total - detailed.reduce((sum, step) => sum + step.value, 0);
    const rows = [
        ...detailed,
        ...(rest > 0.001
            ? [
                  {
                      id: 'rest',
                      label: 'Matières et fabrication (non détaillées)',
                      value: rest,
                  },
              ]
            : []),
    ].sort((a, b) => b.value - a.value);
    const km = Math.round(data.total / CAR_KG_PER_KM);

    return (
        <SectionBox id={`${uid}-titre`} title="Leur poids pour le climat">
            <p>
                <span className="text-2xl font-semibold tabular-nums">
                    {kg.format(data.total)} {data.unit}
                </span>{' '}
                pour le lot de 3 paires, soit à peu près {km} km en voiture
                thermique.
            </p>

            <table className="mt-3 w-full border-collapse text-sm">
                <caption className="sr-only">
                    Répartition de l'impact climat par étape
                </caption>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.id}>
                            <th
                                scope="row"
                                className="w-2/5 py-1 pr-2 text-left font-normal"
                            >
                                {row.label}
                            </th>
                            <td className="py-1">
                                <span
                                    aria-hidden="true"
                                    className="block h-4 min-w-1 rounded-sm border-2 border-ink bg-era-accent"
                                    style={{
                                        width: `${(row.value / data.total) * 100}%`,
                                    }}
                                />
                            </td>
                            <td className="w-24 py-1 pl-2 text-right tabular-nums">
                                {kg.format(row.value)} kg
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>

            <p className="mt-3 text-sm">{data.note}</p>
            <p className="mt-1 text-sm">
                Sources : flux produit Decathlon (champ climateImpactKgCO2e) ;
                voiture thermique 0,218 kg CO2e/km,{' '}
                <a
                    href="https://impactco2.fr/outils/transport"
                    rel="noopener noreferrer"
                    className="underline decoration-2 underline-offset-2"
                >
                    ADEME, Impact CO2
                </a>
                .
            </p>
        </SectionBox>
    );
}
