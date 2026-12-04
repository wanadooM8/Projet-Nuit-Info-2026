import { router } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { MascotArt } from '@/components/mascot-art';
import { say, useMascot } from '@/components/mascot/store';
import { emit } from '@/lib/events';
import { year as museumYear } from '@/routes/museum';
import { index as shopIndex } from '@/routes/shop';
import linesContent from '../../../content/mascot/lines.json';
import { isCorrectAnswer } from './answers';
import { SEEN_KEY } from './index';
import './finale.css';

/**
 * Finale 2046 (MAS-05, SPEC.md § 6, design.md § 6.6).
 *
 * En arrivant en 2046, Kairo « prend le contrôle » : fausse alerte, salle virée
 * au rouge, textes de sa main. Trois questions sur des objets du musée (avec
 * indices) rendent la main à l'Humanité, puis retour en 2026.
 * Garde-fous : Échap ou « Passer » à tout moment, `<dialog>` natif (focus
 * géré, pas de piège), aucune animation si reduced-motion, rien de clignotant,
 * aucun son. Muette : Kairo ne fait pas de discours, seule la consigne reste.
 */

const ARRIVAL_YEAR = 2026;

/** SHP-10 : comme dans tout musée, Kairo propose de sortir par la boutique. */
const SHOP_EXIT_LINE =
    'Dernière chose : comme dans tout bon musée, la sortie passe par la boutique. Je promets de ne rien vous vendre… enfin, presque rien.';

type Question = {
    year: number;
    question: string;
    answers: string[];
    hint: string;
};

const { takeover, questions, resolution } = linesContent.finale as {
    takeover: string[];
    questions: Question[];
    resolution: string[];
};

/** Discours de prise de contrôle : l'alerte, puis quatre phrases de Kairo. */
const SPEECH = [takeover[1], takeover[4], takeover[7], takeover[9]];

type Step =
    | { kind: 'takeover' }
    | { kind: 'question'; index: number }
    | { kind: 'resolution' };

function rememberSeen(outcome: 'human' | 'skipped'): void {
    try {
        window.sessionStorage.setItem(SEEN_KEY, outcome);
    } catch {
        // stockage indisponible : la finale pourra revenir, sans gravité
    }
}

export default function FinaleDialog({ onClose }: { onClose: () => void }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [open, setOpen] = useState(true);
    const [step, setStep] = useState<Step>({ kind: 'takeover' });
    const { settings } = useMascot();
    const muted = settings.verbosity === 0;
    const titleId = useId();

    useEffect(() => {
        const element = dialog.current;

        if (!element) {
            return;
        }

        if (open && !element.open) {
            element.showModal();
            element.querySelector<HTMLElement>('[data-autofocus]')?.focus();
            document.documentElement.dataset.finale = 'takeover';
            emit('finale:start', {});
        }

        if (!open && element.open) {
            element.close();
        }

        return () => {
            delete document.documentElement.dataset.finale;
        };
    }, [open]);

    const finish = (
        outcome: 'human' | 'skipped',
        destination: string = museumYear(ARRIVAL_YEAR).url,
    ) => {
        rememberSeen(outcome);
        setOpen(false);
        onClose();
        emit('finale:end', { outcome });

        if (outcome === 'human') {
            router.visit(destination);
            say({ text: resolution[5], mood: 'happy', priority: 'high' });
        }
    };

    return (
        <dialog
            ref={dialog}
            className="finale"
            aria-labelledby={titleId}
            onCancel={(event) => {
                event.preventDefault();
                finish('skipped');
            }}
        >
            {open ? (
                <div className="finale-panel">
                    <div className="finale-head">
                        <h2 id={titleId}>
                            {step.kind === 'resolution'
                                ? 'Le Pacte de 2046'
                                : 'Kairo a pris le contrôle du musée'}
                        </h2>
                        <button
                            type="button"
                            className="finale-btn finale-btn-quiet"
                            onClick={() => {
                                finish('skipped');
                            }}
                        >
                            Passer <span aria-hidden="true">(Échap)</span>
                        </button>
                    </div>

                    <div className="finale-body">
                        <div className="finale-kairo" aria-hidden="true">
                            <MascotArt
                                mood={
                                    step.kind === 'resolution'
                                        ? 'happy'
                                        : 'glitch'
                                }
                                corruption={step.kind === 'resolution' ? 0 : 1}
                                size={72}
                            />
                        </div>

                        <div className="finale-content">
                            {step.kind === 'takeover' ? (
                                <Takeover
                                    muted={muted}
                                    onAccept={() => {
                                        setStep({ kind: 'question', index: 0 });
                                    }}
                                />
                            ) : null}

                            {step.kind === 'question' ? (
                                <QuestionStep
                                    key={step.index}
                                    index={step.index}
                                    question={questions[step.index]}
                                    onSolved={() => {
                                        setStep(
                                            step.index + 1 < questions.length
                                                ? {
                                                      kind: 'question',
                                                      index: step.index + 1,
                                                  }
                                                : { kind: 'resolution' },
                                        );
                                    }}
                                />
                            ) : null}

                            {step.kind === 'resolution' ? (
                                <Resolution
                                    muted={muted}
                                    onReturn={() => {
                                        finish('human');
                                    }}
                                    onShop={() => {
                                        finish('human', shopIndex().url);
                                    }}
                                />
                            ) : null}
                        </div>
                    </div>
                </div>
            ) : null}
        </dialog>
    );
}

function Takeover({
    muted,
    onAccept,
}: {
    muted: boolean;
    onAccept: () => void;
}) {
    return (
        <>
            <p className="finale-alert">{takeover[0]}</p>
            {muted ? (
                <p>
                    Pour rendre le musée aux humains, réponds à trois questions
                    sur des objets exposés. Des indices sont disponibles.
                </p>
            ) : (
                SPEECH.map((line) => <p key={line}>{line}</p>)
            )}
            <div className="finale-actions">
                <button
                    type="button"
                    className="finale-btn"
                    data-autofocus
                    onClick={onAccept}
                >
                    Reprendre la main
                </button>
            </div>
        </>
    );
}

function QuestionStep({
    index,
    question,
    onSolved,
}: {
    index: number;
    question: Question;
    onSolved: () => void;
}) {
    const inputId = useId();
    const [value, setValue] = useState('');
    const [misses, setMisses] = useState(0);
    const [showHint, setShowHint] = useState(false);
    const [solved, setSolved] = useState(false);
    const [feedback, setFeedback] = useState('');
    const input = useRef<HTMLInputElement>(null);
    const next = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        input.current?.focus();
    }, []);

    const revealed = misses >= 2;
    const answered = solved || revealed;

    useEffect(() => {
        if (answered) {
            next.current?.focus();
        }
    }, [answered]);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (isCorrectAnswer(value, question.answers)) {
            setSolved(true);
            setFeedback(`Exact : ${question.answers[0]}.`);

            return;
        }

        setMisses((count) => count + 1);
        setFeedback(
            misses + 1 >= 2
                ? `Ce n'est pas ça. La réponse était : ${question.answers[0]}. Tu peux continuer.`
                : "Ce n'est pas ça. Essaie encore, ou demande un indice.",
        );
    };

    return (
        <form onSubmit={submit} noValidate>
            <p className="finale-count">
                Question {index + 1} sur {questions.length} · salle{' '}
                {question.year}
            </p>
            <label htmlFor={inputId} className="finale-question">
                {question.question}
            </label>
            <input
                ref={input}
                id={inputId}
                className="finale-input"
                type="text"
                autoComplete="off"
                value={value}
                disabled={answered}
                onChange={(event) => {
                    setValue(event.target.value);
                }}
            />
            {showHint ? (
                <p className="finale-hint">Indice : {question.hint}</p>
            ) : null}
            <p className="finale-feedback" role="status" aria-live="polite">
                {feedback}
            </p>
            <div className="finale-actions">
                {answered ? (
                    <button
                        ref={next}
                        type="button"
                        className="finale-btn"
                        onClick={onSolved}
                    >
                        {index + 1 < questions.length
                            ? 'Question suivante'
                            : 'Rendre les clés'}
                    </button>
                ) : (
                    <>
                        <button type="submit" className="finale-btn">
                            Valider
                        </button>
                        <button
                            type="button"
                            className="finale-btn finale-btn-quiet"
                            disabled={showHint}
                            onClick={() => {
                                setShowHint(true);
                                input.current?.focus();
                            }}
                        >
                            Un indice
                        </button>
                    </>
                )}
            </div>
        </form>
    );
}

function Resolution({
    muted,
    onReturn,
    onShop,
}: {
    muted: boolean;
    onReturn: () => void;
    onShop: () => void;
}) {
    return (
        <>
            {muted ? (
                <p>{resolution[3]}</p>
            ) : (
                [resolution[0], resolution[1], resolution[3]].map((line) => (
                    <p key={line}>{line}</p>
                ))
            )}
            {muted ? null : <p>{SHOP_EXIT_LINE}</p>}
            <div className="finale-actions">
                <button
                    type="button"
                    className="finale-btn"
                    ref={(button) => {
                        button?.focus();
                    }}
                    onClick={onReturn}
                >
                    Retour en 2026
                </button>
                <button
                    type="button"
                    className="finale-btn finale-btn-quiet"
                    onClick={onShop}
                >
                    Sortir par la boutique
                </button>
            </div>
        </>
    );
}
