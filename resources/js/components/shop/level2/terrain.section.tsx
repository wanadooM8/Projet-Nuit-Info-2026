import { useId, useState } from 'react';
import { SectionBox } from '@/components/shop/everyday/section-box';
import type { SectionProps } from '@/components/shop/sections/types';

type TerrainData = {
    surfaces: string[];
    tire: string;
    pressureBar: { min: number; max: number };
    pressurePsi: { min: number; max: number };
    tireWidthMm: { min: number; max: number };
    maxLoadKg: number;
    usageRestriction: string;
};

type Ground = {
    id: string;
    label: string;
    /** Position dans la plage de pression du pneu : 1 = maxi, 0 = mini. */
    position: number;
    advice: string;
};

const GROUNDS: Ground[] = [
    {
        id: 'bitume',
        label: 'Bitume',
        position: 1,
        advice: 'Pression haute : le pneu roule vite et se déforme peu. Vérifiez-la avant chaque sortie, un pneu perd un peu d’air chaque semaine.',
    },
    {
        id: 'chemin',
        label: 'Chemin de terre',
        position: 0.5,
        advice: 'Pression moyenne : assez souple pour absorber les ornières, assez ferme pour ne pas pincer la chambre à air sur une racine.',
    },
    {
        id: 'gravier',
        label: 'Gravier caillouteux',
        position: 0,
        advice: 'Pression basse : le pneu s’écrase sur les cailloux et garde l’adhérence. Plus bas que le minimum, la chambre à air risque de pincer : passez en tubeless.',
    },
];

const bar = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 });

/** Mise en situation terrain : surface ⇒ pression conseillée dans la plage du pneu. */
export default function TerrainSection({ data }: SectionProps<TerrainData>) {
    const uid = useId();
    const [groundId, setGroundId] = useState(GROUNDS[1].id);
    const ground = GROUNDS.find((item) => item.id === groundId) ?? GROUNDS[1];
    const { min, max } = data.pressureBar;
    const pressure = min + (max - min) * ground.position;
    const psi = Math.round(pressure * 14.5038);

    return (
        <SectionBox
            id={`${uid}-titre`}
            title="Quelle pression pour quel terrain ?"
        >
            <fieldset>
                <legend className="font-semibold">Vous roulez sur…</legend>
                <div className="mt-2 flex flex-wrap gap-2">
                    {GROUNDS.map((item) => (
                        <label
                            key={item.id}
                            className="flex cursor-pointer items-center gap-2 rounded-sm border-2 border-ink px-3 py-1.5 has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"
                        >
                            <input
                                type="radio"
                                name={`${uid}-terrain`}
                                checked={item.id === ground.id}
                                onChange={() => {
                                    setGroundId(item.id);
                                }}
                                className="size-4 accent-ink"
                            />
                            {item.label}
                        </label>
                    ))}
                </div>
            </fieldset>

            <div className="mt-4" aria-live="polite">
                <p>
                    <span className="text-2xl font-semibold tabular-nums">
                        {bar.format(pressure)} bar
                    </span>{' '}
                    <span className="tabular-nums">(≈ {psi} psi)</span>
                </p>
                <div
                    aria-hidden="true"
                    className="relative mt-2 h-5 rounded-sm border-2 border-ink bg-era-panel"
                >
                    <span
                        className="absolute top-0 h-full w-1.5 bg-ink motion-safe:transition-[left]"
                        style={{
                            left: `calc(${ground.position * 100}% - 3px)`,
                        }}
                    />
                </div>
                <p className="mt-1 flex justify-between text-sm tabular-nums">
                    <span>mini {bar.format(min)} bar</span>
                    <span>maxi {bar.format(max)} bar</span>
                </p>
                <p className="mt-2">{ground.advice}</p>
            </div>

            <ul className="mt-3 list-disc pl-5 text-sm">
                <li>
                    Pneus : {data.tire}. Le cadre accepte de{' '}
                    {data.tireWidthMm.min} à {data.tireWidthMm.max} mm.
                </li>
                <li>Testé sur : {data.surfaces.join(', ')}.</li>
                <li>{data.usageRestriction}.</li>
            </ul>
        </SectionBox>
    );
}
