import { useId, useState } from 'react';
import { focusRing, plate } from './size-store';
import type { SectionProps } from '@/components/shop/sections/types';

type WorkshopData = {
    guarantee: { part: string; duration: string }[];
    maintenance: string[];
    storage: string[];
    inTheBox: string[];
};

type Service = { id: string; label: string; minutes: number };

const SERVICES: Service[] = [
    { id: 'assembly', label: 'Montage et réglage à la taille', minutes: 45 },
    {
        id: 'first-month',
        label: 'Révision du premier mois (câbles, freins, rayons)',
        minutes: 30,
    },
];

/** Créneaux de démonstration : ils ne viennent d'aucun atelier réel. */
const DEMO_SLOTS = [
    'samedi 9 h 30',
    'samedi 14 h',
    'mardi 18 h 15',
    'mercredi 10 h',
];

/**
 * Atelier : choisir une prestation et un créneau d'exemple. La réservation est simulée,
 * rien n'est envoyé ; la confirmation le dit en toutes lettres.
 */
export default function WorkshopSection({ data }: SectionProps<WorkshopData>) {
    const titleId = useId();
    const name = useId();
    const [serviceId, setServiceId] = useState(SERVICES[0].id);
    const [slot, setSlot] = useState<string | null>(null);
    const [confirmed, setConfirmed] = useState(false);
    const service =
        SERVICES.find((candidate) => candidate.id === serviceId) ?? SERVICES[0];

    return (
        <section
            aria-labelledby={titleId}
            className={`grid gap-4 p-4 ${plate}`}
        >
            <h2 id={titleId} className="text-xl font-semibold">
                Atelier
            </h2>

            <form
                className="grid gap-3"
                onSubmit={(event) => {
                    event.preventDefault();
                    setConfirmed(slot !== null);
                }}
            >
                <fieldset className="grid gap-1">
                    <legend className="font-semibold">Prestation</legend>
                    {SERVICES.map((candidate) => (
                        <label
                            key={candidate.id}
                            className="flex items-center gap-2"
                        >
                            <input
                                type="radio"
                                name={`${name}-service`}
                                checked={candidate.id === serviceId}
                                onChange={() => {
                                    setServiceId(candidate.id);
                                    setConfirmed(false);
                                }}
                                className="accent-[var(--ink)]"
                            />
                            {candidate.label}, {candidate.minutes} min
                        </label>
                    ))}
                </fieldset>
                <fieldset className="flex flex-wrap gap-2">
                    <legend className="mb-1 font-semibold">
                        Créneau (exemples, pas un vrai planning)
                    </legend>
                    {DEMO_SLOTS.map((candidate) => (
                        <label
                            key={candidate}
                            className="cursor-pointer rounded-sm border-[3px] border-ink px-3 py-1 has-[:checked]:bg-ink has-[:checked]:text-cream has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ink"
                        >
                            <input
                                type="radio"
                                name={`${name}-slot`}
                                className="sr-only"
                                checked={candidate === slot}
                                onChange={() => {
                                    setSlot(candidate);
                                    setConfirmed(false);
                                }}
                            />
                            {candidate}
                        </label>
                    ))}
                </fieldset>
                <button
                    type="submit"
                    disabled={slot === null}
                    className={`justify-self-start rounded-sm border-[3px] border-ink bg-era-accent px-4 py-1 font-semibold shadow-[3px_3px_0_var(--ink)] disabled:cursor-not-allowed disabled:opacity-60 ${focusRing}`}
                >
                    Simuler la réservation
                </button>
                <p aria-live="polite" className="min-h-6">
                    {confirmed &&
                        `Simulation : ${service.label.toLowerCase()}, ${slot}. Aucune demande n'a été envoyée.`}
                </p>
            </form>

            <div className="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <h3 className="font-semibold">Garanties</h3>
                    <dl className="grid gap-0.5">
                        {data.guarantee.map((row) => (
                            <div
                                key={row.part}
                                className="flex justify-between gap-3 border-b-2 border-dashed border-ink"
                            >
                                <dt>{row.part}</dt>
                                <dd className="font-semibold">
                                    {row.duration}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </div>
                <div>
                    <h3 className="font-semibold">Dans le carton</h3>
                    <ul className="grid gap-0.5">
                        {data.inTheBox.map((item) => (
                            <li key={item}>{item.replace(/^-\s*/, '')}</li>
                        ))}
                    </ul>
                </div>
            </div>
            <details className="text-sm">
                <summary className="cursor-pointer font-semibold">
                    Entretien et stockage
                </summary>
                <ul className="mt-1 grid gap-0.5 pl-4">
                    {[...data.maintenance, ...data.storage].map((line) => (
                        <li key={line}>{line}</li>
                    ))}
                </ul>
            </details>
        </section>
    );
}
