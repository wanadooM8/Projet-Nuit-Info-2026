import { Head } from '@inertiajs/react';
import { useEffect } from 'react';
import {
    ExhibitDetail,
    type ExhibitDetailData,
} from '@/components/exhibit-detail';
import {
    Podium,
    ROOM_COUNT,
    FIRST_YEAR,
    useCorridor,
} from '@/components/museum';
import type { CorridorExhibit } from '@/components/museum';
import '@/components/museum/corridor.css';

type CorridorProps = {
    currentYear: number;
    exhibits: CorridorExhibit[];
    votes: Record<string, number>;
    votedYears: number[];
    eras: { id: number; name: string; start_year: number; end_year: number }[];
    exhibitDetail?: ExhibitDetailData | null;
};

/** Nombre de salles rendues de part et d'autre de l'année courante (design.md §8). */
const VISIBLE_RADIUS = 3;

export default function Corridor({
    currentYear,
    exhibits,
    eras,
    votes,
    votedYears,
    exhibitDetail,
}: CorridorProps) {
    const { stage, track, index, interacted, step, handlers } =
        useCorridor(currentYear);
    const year = FIRST_YEAR + index;
    const current = exhibits[index];
    const era = eras.find((e) => year >= e.start_year && year <= e.end_year);

    useEffect(() => {
        const root = document.querySelector<HTMLElement>('[data-era]');

        if (root) {
            root.dataset.era = String(current?.era ?? 1);
        }

        window.history.replaceState(window.history.state, '', `/annee/${year}`);
    }, [year, current]);

    return (
        <>
            <Head title={`Salle ${year}`} />
            <div
                ref={stage}
                className="corridor"
                style={{ '--rooms': ROOM_COUNT } as React.CSSProperties}
                {...handlers}
            >
                <p className="sr-only" role="status" aria-live="polite">
                    Salle {year}
                    {era ? ` — ${era.name}` : ''} : {current?.title}.
                </p>
                <h1 className="sr-only">
                    Le Musée des Réussites — couloir des années
                </h1>
                <div
                    className="view"
                    tabIndex={0}
                    role="group"
                    aria-roledescription="carrousel"
                    aria-label="Couloir du musée : ← → pour changer d'année"
                >
                    <div ref={track} className="track">
                        {exhibits.map((exhibit, i) => {
                            const far = Math.abs(i - index) > VISIBLE_RADIUS;

                            return (
                                <section
                                    key={exhibit.year}
                                    className="sl"
                                    data-far={far}
                                    aria-hidden={i !== index}
                                    aria-label={`Salle ${exhibit.year}`}
                                    style={{ '--i': i } as React.CSSProperties}
                                >
                                    {far ? null : (
                                        <Podium
                                            exhibit={exhibit}
                                            votes={votes[exhibit.year] ?? 0}
                                            voted={votedYears.includes(
                                                exhibit.year,
                                            )}
                                        />
                                    )}
                                </section>
                            );
                        })}
                    </div>
                </div>
                <div className="nav">
                    <p className="hint" data-hidden={interacted}>
                        ← glisse pour avancer dans le temps →
                    </p>
                    <div className="nav-btns">
                        <button
                            type="button"
                            className="nav-btn"
                            aria-label="Année précédente"
                            disabled={index === 0}
                            onClick={() => {
                                step(-1);
                            }}
                        >
                            ←
                        </button>
                        <button
                            type="button"
                            className="nav-btn"
                            aria-label="Année suivante"
                            disabled={index === ROOM_COUNT - 1}
                            onClick={() => {
                                step(1);
                            }}
                        >
                            →
                        </button>
                    </div>
                </div>
            </div>
            <ExhibitDetail
                detail={exhibitDetail}
                votes={votes}
                votedYears={votedYears}
            />
        </>
    );
}
