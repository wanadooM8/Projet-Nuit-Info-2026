import { Link, router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import VoteButton from '@/components/vote-button';
import { useMuseumEvent } from '@/lib/events';
import { index as shopIndex, show as shopShow } from '@/routes/shop';
import './exhibit-detail.css';

export type ExhibitDetailData = {
    year: number;
    slug: string;
    title: string;
    kind: 'real' | 'present' | 'imagined';
    category: string;
    emoji: string;
    tagline: string;
    summary: string;
    body: string[];
    did_you_know: string;
    people: string[];
    place: string;
    sources: { label: string; url: string }[];
    image_alt: string;
    mascot: { comment: string; bluff: string };
    era: number;
    malice: number;
    /** Produit du catalogue qui cite cet objet dans `related` (SHP-10), si le serveur le fournit. */
    replica?: { slug: string; title: string } | null;
};

type ExhibitDetailProps = {
    detail?: ExhibitDetailData | null;
    votes: Record<string, number>;
    votedYears: number[];
};

function kindLabel(kind: ExhibitDetailData['kind']): string {
    if (kind === 'real') {
        return 'Objet réel';
    }

    if (kind === 'present') {
        return 'Présent · 2026';
    }

    return 'Objet imaginé';
}

function DetailVisual({ detail }: { detail: ExhibitDetailData }) {
    const [missing, setMissing] = useState(false);

    useEffect(() => {
        setMissing(false);
    }, [detail.year]);

    return (
        <div className="exhibit-visual">
            {missing ? (
                <span className="exhibit-visual-emoji" aria-hidden="true">
                    {detail.emoji}
                </span>
            ) : (
                <img
                    src={`/images/exhibits/era-${detail.era}/${detail.year}.svg`}
                    alt={detail.image_alt || detail.title}
                    onError={() => {
                        setMissing(true);
                    }}
                />
            )}
        </div>
    );
}

/**
 * Panneau détaillé d'un objet (vitrine ouverte) chargé à la demande via Inertia.
 */
export function ExhibitDetail({
    detail,
    votes,
    votedYears,
}: ExhibitDetailProps) {
    const [openYear, setOpenYear] = useState<number | null>(null);
    const [loading, setLoading] = useState(false);
    const closeButtonRef = useRef<HTMLButtonElement>(null);
    const triggerRef = useRef<HTMLElement | null>(null);

    const close = useCallback(() => {
        setOpenYear(null);
        setLoading(false);

        const trigger = triggerRef.current;
        triggerRef.current = null;
        window.requestAnimationFrame(() => {
            trigger?.focus();
        });
    }, []);

    useMuseumEvent('museum:exhibit-opened', ({ year }) => {
        if (document.activeElement instanceof HTMLElement) {
            triggerRef.current = document.activeElement;
        }

        setOpenYear(year);

        if (detail?.year === year) {
            setLoading(false);
            return;
        }

        setLoading(true);
        router.reload({
            only: ['exhibitDetail'],
            data: { detail: year },
            preserveUrl: true,
            onFinish: () => {
                setLoading(false);
            },
        });
    });

    useEffect(() => {
        if (openYear === null) {
            return;
        }

        closeButtonRef.current?.focus();

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => {
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [openYear, close]);

    if (openYear === null) {
        return null;
    }

    const activeDetail = detail && detail.year === openYear ? detail : null;

    return (
        <div
            className="exhibit-backdrop"
            role="presentation"
            onClick={(event) => {
                if (event.target === event.currentTarget) {
                    close();
                }
            }}
        >
            <div
                className="exhibit-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="exhibit-dialog-title"
                data-era={activeDetail?.era}
            >
                <div className="exhibit-header">
                    <div className="exhibit-badges">
                        <span className="exhibit-year-badge">{openYear}</span>
                        {activeDetail ? (
                            <span className="exhibit-kind-badge">
                                {kindLabel(activeDetail.kind)}
                            </span>
                        ) : null}
                    </div>
                    <button
                        ref={closeButtonRef}
                        type="button"
                        className="exhibit-close"
                        aria-label="Fermer la fiche"
                        onClick={close}
                    >
                        ✕
                    </button>
                </div>

                {loading || !activeDetail ? (
                    <div className="exhibit-loading" aria-busy="true">
                        <h2 id="exhibit-dialog-title" className="exhibit-title">
                            Chargement de la salle {openYear}…
                        </h2>
                        <div className="exhibit-skeleton" />
                        <div className="exhibit-skeleton" />
                    </div>
                ) : (
                    <>
                        <div className="exhibit-hero">
                            <DetailVisual detail={activeDetail} />
                            <div className="exhibit-heading">
                                <h2
                                    id="exhibit-dialog-title"
                                    className="exhibit-title"
                                >
                                    {activeDetail.title}
                                </h2>
                                <p className="exhibit-tagline">
                                    {activeDetail.tagline}
                                </p>
                            </div>
                        </div>

                        <div className="exhibit-body">
                            <p className="exhibit-summary">
                                {activeDetail.summary}
                            </p>
                            {activeDetail.body.map((paragraph, index) => (
                                <p key={index}>{paragraph}</p>
                            ))}
                        </div>

                        {activeDetail.did_you_know ? (
                            <div className="exhibit-callout">
                                <p className="exhibit-callout-title">
                                    Le saviez-vous ?
                                </p>
                                <p>{activeDetail.did_you_know}</p>
                            </div>
                        ) : null}

                        {activeDetail.people.length > 0 ||
                        activeDetail.place ? (
                            <div className="exhibit-meta">
                                {activeDetail.people.length > 0 ? (
                                    <div>
                                        <strong>Acteurs :</strong>{' '}
                                        {activeDetail.people.join(', ')}
                                    </div>
                                ) : null}
                                {activeDetail.place ? (
                                    <div>
                                        <strong>Lieu :</strong>{' '}
                                        {activeDetail.place}
                                    </div>
                                ) : null}
                            </div>
                        ) : null}

                        {activeDetail.sources.length > 0 ? (
                            <div className="exhibit-sources">
                                <strong>Sources :</strong>
                                <ul>
                                    {activeDetail.sources.map((source) => (
                                        <li key={source.url}>
                                            <a
                                                href={source.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                {source.label || source.url}
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ) : null}

                        {activeDetail.mascot.comment ? (
                            <div className="exhibit-kairo">
                                <p className="exhibit-callout-title">Kairo</p>
                                <p>{activeDetail.mascot.comment}</p>
                            </div>
                        ) : null}

                        <p className="exhibit-shop">
                            {activeDetail.replica ? (
                                <Link
                                    href={
                                        shopShow(activeDetail.replica.slug).url
                                    }
                                >
                                    La réplique est en boutique :{' '}
                                    {activeDetail.replica.title}
                                </Link>
                            ) : (
                                <Link href={shopIndex().url}>
                                    Des répliques vous attendent à la boutique
                                    du musée
                                </Link>
                            )}
                        </p>

                        <div className="exhibit-footer">
                            <VoteButton
                                year={activeDetail.year}
                                count={votes[activeDetail.year] ?? 0}
                                voted={votedYears.includes(activeDetail.year)}
                            />
                            <button
                                type="button"
                                className="plaque-more"
                                onClick={close}
                            >
                                Fermer
                            </button>
                        </div>
                    </>
                )}
            </div>
        </div>
    );
}
