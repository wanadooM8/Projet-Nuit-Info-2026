import { useId } from 'react';
import { SizePicker } from './size-picker';
import { formatNumber, plate, useFrameSize } from './size-store';
import { useReader } from '@/components/shop/sections/reader-context';
import type { SectionProps } from '@/components/shop/sections/types';

type SizeGeometry = {
    size: string;
    handlebarMm: number;
    stemMm: number;
    crankMm: number;
    seatpostMm: number;
};

type GeometryData = {
    frame: string;
    fork: string;
    frameWeightG: number;
    maxTireMm: number;
    handlebar: {
        material: string;
        diameterMm: number;
        flareDeg: number;
        reachMm: number;
        dropMm: number;
    };
    bySize: SizeGeometry[];
    notes: string[];
};

type WeightData = { sizes: { size: string; kg: number }[] };

/**
 * Plan d'atelier : le cadre de profil avec ses cotes, et les mêmes cotes en texte
 * (un lecteur d'écran n'a pas à lire le dessin). Le sélecteur de taille est partagé
 * avec les sections poids et stock.
 */
export default function GeometrySection({
    product,
    data,
}: SectionProps<GeometryData>) {
    const titleId = useId();
    const [size] = useFrameSize();
    const { level } = useReader();
    const current =
        data.bySize.find((row) => row.size === size) ?? data.bySize[0];
    const weights = (product.data?.['weight-by-size'] as WeightData | undefined)
        ?.sizes;
    const weightKg = weights?.find((row) => row.size === current.size)?.kg;

    const dimensions = [
        { label: 'Cintre', value: `${current.handlebarMm} mm` },
        { label: 'Potence', value: `${current.stemMm} mm` },
        { label: 'Manivelles', value: `${formatNumber(current.crankMm)} mm` },
        { label: 'Tige de selle', value: `${current.seatpostMm} mm × 27,2 mm` },
        ...(weightKg
            ? [{ label: 'Vélo complet', value: `${formatNumber(weightKg)} kg` }]
            : []),
    ];

    return (
        <section
            aria-labelledby={titleId}
            className={`grid gap-4 p-4 ${plate}`}
        >
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id={titleId} className="text-xl font-semibold">
                    Géométrie, taille {current.size}
                </h2>
                <SizePicker sizes={data.bySize.map((row) => row.size)} />
            </div>

            <div className="grid gap-4">
                <svg
                    viewBox="0 0 480 280"
                    aria-hidden="true"
                    className="w-full"
                    fill="none"
                    stroke="var(--ink)"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <g strokeWidth={2} strokeDasharray="4 6" opacity={0.6}>
                        <path d="M0 236h480M100 0v280M380 0v280" />
                    </g>
                    <circle cx="100" cy="190" r="74" strokeWidth={6} />
                    <circle cx="380" cy="190" r="74" strokeWidth={6} />
                    <path
                        d="M100 190L220 196L196 70L346 78L380 190M220 196L346 78M196 70l-6-30"
                        strokeWidth={8}
                    />
                    <path d="M346 78l8-36h34" strokeWidth={6} />
                    <path d="M170 34h44" strokeWidth={10} />
                    <circle
                        cx="220"
                        cy="196"
                        r={6 + current.crankMm / 25}
                        strokeWidth={5}
                    />
                    <path
                        d={`M220 196l${current.crankMm / 6} ${current.crankMm / 5}`}
                        strokeWidth={6}
                    />

                    <g strokeWidth={2} fontSize="14" fontWeight={600}>
                        <path d="M354 26h34M354 20v12M388 20v12" />
                        <text
                            x="371"
                            y="16"
                            textAnchor="middle"
                            fill="var(--ink)"
                            stroke="none"
                        >
                            potence {current.stemMm}
                        </text>
                        <path d="M178 22l-12 0M166 16v12" />
                        <text
                            x="150"
                            y="20"
                            textAnchor="end"
                            fill="var(--ink)"
                            stroke="none"
                        >
                            tige {current.seatpostMm}
                        </text>
                        <text x="236" y="272" fill="var(--ink)" stroke="none">
                            manivelle {formatNumber(current.crankMm)}
                        </text>
                        <text x="410" y="60" fill="var(--ink)" stroke="none">
                            cintre {current.handlebarMm}
                        </text>
                    </g>
                </svg>

                <dl className="grid content-start gap-1 tabular-nums">
                    {dimensions.map((row) => (
                        <div
                            key={row.label}
                            className="flex justify-between gap-4 border-b-2 border-dashed border-ink py-1"
                        >
                            <dt>{row.label}</dt>
                            <dd className="font-semibold">{row.value}</dd>
                        </div>
                    ))}
                </dl>
            </div>

            {level === 'beginner' && (
                <p className="text-sm">
                    Cintre : largeur du guidon, d'une épaule à l'autre. Potence
                    : la pièce qui avance le guidon ; plus elle est longue, plus
                    on est penché. Manivelle : le bras qui porte la pédale.
                </p>
            )}

            <dl className="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                <div>
                    <dt className="inline font-semibold">Cadre : </dt>
                    <dd className="inline">
                        {data.frame}, {formatNumber(data.frameWeightG / 1000)}{' '}
                        kg
                    </dd>
                </div>
                <div>
                    <dt className="inline font-semibold">Fourche : </dt>
                    <dd className="inline">{data.fork}</dd>
                </div>
                <div>
                    <dt className="inline font-semibold">Cintre : </dt>
                    <dd className="inline">
                        {data.handlebar.material}, Ø{' '}
                        {formatNumber(data.handlebar.diameterMm)} mm, évasement{' '}
                        {data.handlebar.flareDeg}°, reach{' '}
                        {data.handlebar.reachMm} mm, drop{' '}
                        {data.handlebar.dropMm} mm
                    </dd>
                </div>
                <div>
                    <dt className="inline font-semibold">Passage de pneu : </dt>
                    <dd className="inline">
                        jusqu'à {data.maxTireMm} mm en 700
                    </dd>
                </div>
            </dl>
        </section>
    );
}
