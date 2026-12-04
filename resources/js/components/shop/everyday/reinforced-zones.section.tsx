import { useId, useState } from 'react';
import type { SectionProps } from '@/components/shop/sections/types';
import { SectionBox } from './section-box';

type Zone = { id: 'heel' | 'toe' | 'sole'; label: string; detail: string };

type ZonesData = {
    zones: Zone[];
    benefits: Array<{ label: string; value: string }>;
    loop: string[];
    labTests: string[];
};

/** Tracés du pied de profil (talon à gauche, orteils à droite). */
const ZONE_PATHS: Record<Zone['id'], string> = {
    heel: 'M40 118 C28 116 22 100 30 88 L52 92 L58 120 Z',
    sole: 'M58 120 L52 92 C90 100 130 104 170 104 L176 128 C140 130 96 126 58 120 Z',
    toe: 'M170 104 C196 102 216 106 224 116 C226 126 214 132 196 132 L176 128 Z',
};

/** Pied en chaussette ; talon, plante et orteils renforcés s'allument au survol ou au focus. */
export default function ReinforcedZonesSection({
    data,
}: SectionProps<ZonesData>) {
    const uid = useId();
    const [active, setActive] = useState<Zone['id'] | null>(null);
    const current = data.zones.find((zone) => zone.id === active);

    return (
        <SectionBox
            id={`${uid}-titre`}
            title="Là où ça frotte, c'est plus épais"
        >
            <svg
                viewBox="0 0 250 150"
                className="mx-auto h-auto w-full max-w-sm"
                role="img"
                aria-label="Chaussette vue de profil : talon, plante du pied et orteils renforcés."
            >
                <path
                    d="M70 10 L120 10 L122 70 C150 84 200 90 222 108 C230 122 220 134 196 134 L60 124 C30 122 18 104 28 86 C36 74 60 74 70 64 Z"
                    className="fill-era-wall stroke-ink"
                    strokeWidth={5}
                    strokeLinejoin="round"
                />
                <path
                    d="M70 10 L120 10 L120 24 L70 24 Z"
                    className="fill-era-accent-2 stroke-ink"
                    strokeWidth={4}
                />
                {data.zones.map((zone) => (
                    <path
                        key={zone.id}
                        d={ZONE_PATHS[zone.id]}
                        className={`stroke-ink motion-safe:transition-colors ${
                            active === zone.id
                                ? 'fill-era-accent'
                                : 'fill-era-panel'
                        }`}
                        strokeWidth={4}
                        strokeLinejoin="round"
                        onMouseEnter={() => {
                            setActive(zone.id);
                        }}
                        onMouseLeave={() => {
                            setActive(null);
                        }}
                    />
                ))}
            </svg>

            <ul
                className="mt-3 flex flex-wrap gap-2"
                aria-label="Zones renforcées"
            >
                {data.zones.map((zone) => (
                    <li key={zone.id}>
                        <button
                            type="button"
                            aria-pressed={active === zone.id}
                            onMouseEnter={() => {
                                setActive(zone.id);
                            }}
                            onFocus={() => {
                                setActive(zone.id);
                            }}
                            onClick={() => {
                                setActive(active === zone.id ? null : zone.id);
                            }}
                            className="rounded-sm border-2 border-ink px-3 py-1 font-semibold focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink aria-pressed:bg-ink aria-pressed:text-cream"
                        >
                            {zone.label}
                        </button>
                    </li>
                ))}
            </ul>
            <p className="mt-2 min-h-6" aria-live="polite">
                {current ? current.detail : 'Survolez ou choisissez une zone.'}
            </p>

            <div className="mt-3 flex flex-col gap-1">
                {data.loop.map((line) => (
                    <p key={line}>{line}</p>
                ))}
            </div>
        </SectionBox>
    );
}
