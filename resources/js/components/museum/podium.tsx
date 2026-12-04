import { useState } from 'react';
import type { CSSProperties } from 'react';
import VoteButton from '@/components/vote-button';
import { emit } from '@/lib/events';

export type CorridorExhibit = {
    year: number;
    slug: string;
    title: string;
    tagline: string;
    kind: 'real' | 'present' | 'imagined';
    era: number;
    emoji: string;
    image_alt: string;
};

const SPARKS = Array.from({ length: 7 }, (_, k) => {
    const angle = (k / 7) * Math.PI * 2;

    return {
        '--dx': `${Math.round(Math.cos(angle) * 60)}px`,
        '--dy': `${Math.round(Math.sin(angle) * 60 - 20)}px`,
    } as CSSProperties;
});

/** Objet de la salle : illustration par convention, sinon l'emoji de la fiche. */
function ExhibitObject({ exhibit }: { exhibit: CorridorExhibit }) {
    const [missing, setMissing] = useState(false);

    return (
        <span className="ow-inner">
            {missing ? (
                <span aria-hidden="true">{exhibit.emoji}</span>
            ) : (
                <img
                    src={`/images/exhibits/era-${exhibit.era}/${exhibit.year}.svg`}
                    alt=""
                    loading="lazy"
                    draggable={false}
                    onError={() => {
                        setMissing(true);
                    }}
                />
            )}
        </span>
    );
}

/** Podium de l'époque + objet + plaque d'une salle (design.md §3.3, §6.3). */
export function Podium({
    exhibit,
    votes = 0,
    voted = false,
}: {
    exhibit: CorridorExhibit;
    votes?: number;
    voted?: boolean;
}) {
    const [jump, setJump] = useState(false);
    const [sparks, setSparks] = useState(0);

    const bounce = () => {
        setJump(true);
        setSparks((count) => count + 1);
        window.setTimeout(() => {
            setJump(false);
        }, 700);
    };

    return (
        <div className="pod" data-era={exhibit.era} data-jump={jump}>
            <div className="ow" onClick={bounce} role="presentation">
                <ExhibitObject exhibit={exhibit} />
                {sparks > 0 && jump
                    ? SPARKS.map((style, k) => (
                          <span
                              key={`${sparks}-${k}`}
                              className="spark"
                              style={style}
                              aria-hidden="true"
                          >
                              ✦
                          </span>
                      ))
                    : null}
            </div>
            <div className="pod-body" onClick={bounce} role="presentation">
                <div className="pod-top" />
            </div>
            <div className="pod-shadow" />
            <div className="plaque">
                <span className="plaque-year">{exhibit.year}</span>
                <h2 className="plaque-title">{exhibit.title}</h2>
                <p className="plaque-tagline">{exhibit.tagline}</p>
                {exhibit.year >= 2026 ? (
                    <span className="plaque-tag">objet imaginé</span>
                ) : null}
                <br />
                <VoteButton
                    year={exhibit.year}
                    count={votes}
                    voted={voted}
                />{' '}
                <button
                    type="button"
                    className="plaque-more"
                    onClick={() => {
                        emit('museum:exhibit-opened', { year: exhibit.year });
                    }}
                >
                    Découvrir
                </button>
            </div>
        </div>
    );
}
