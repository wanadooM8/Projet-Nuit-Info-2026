import { useEffect, useId, useRef, useState } from 'react';
import { useReader } from '@/components/shop/sections/reader-context';
import './a11y.css';

type TextSize = 'normal' | 'large' | 'larger';
type Spacing = 'normal' | 'loose';

type Preferences = {
    textSize: TextSize;
    spacing: Spacing;
    calm: boolean;
};

const STORAGE_KEY = 'musee.boutique.a11y';

const DEFAULTS: Preferences = {
    textSize: 'normal',
    spacing: 'normal',
    calm: false,
};

/** Taille de la police racine : tout le texte Tailwind (en rem) suit. */
const ROOT_FONT_SIZES: Record<TextSize, string> = {
    normal: '',
    large: '118.75%',
    larger: '137.5%',
};

const TEXT_SIZES: Array<{ value: TextSize; label: string }> = [
    { value: 'normal', label: 'A' },
    { value: 'large', label: 'A+' },
    { value: 'larger', label: 'A++' },
];

const control =
    'cursor-pointer rounded-sm border-2 border-ink px-3 py-1 text-sm font-semibold has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink';

const button =
    'rounded-sm border-2 border-ink px-3 py-1 text-sm font-semibold aria-pressed:bg-ink aria-pressed:text-cream focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ink disabled:cursor-not-allowed disabled:opacity-60';

function readPreferences(): Preferences {
    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);

        return stored
            ? { ...DEFAULTS, ...(JSON.parse(stored) as Partial<Preferences>) }
            : DEFAULTS;
    } catch {
        return DEFAULTS;
    }
}

function writePreferences(preferences: Preferences): void {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(preferences));
    } catch {
        // Stockage bloqué (navigation privée) : les réglages valent pour cette visite seulement.
    }
}

function textOf(element: Element | null | undefined): string {
    return element?.textContent?.replace(/\s+/g, ' ').trim() ?? '';
}

/**
 * Ce que lit la synthèse vocale : l'en-tête de la fiche (titre, accroche, prix, texte
 * du niveau choisi), puis le plan de la fiche (titres des sections).
 */
function speechScript(sheet: HTMLElement): string {
    const header = sheet.querySelector('header');
    const headerLines = header
        ? Array.from(header.querySelectorAll('h1, p'))
              .filter((element) => !element.closest('fieldset'))
              .map(textOf)
        : [];
    const sectionTitles = Array.from(
        sheet.querySelectorAll('.shop-section h2'),
    ).map(textOf);
    const plan =
        sectionTitles.length > 0
            ? [`Sur cette fiche : ${sectionTitles.join(', ')}.`]
            : [];

    return [...headerLines, ...plan]
        .filter(Boolean)
        .join('. ')
        .replace(/\.\s*\./g, '.');
}

/**
 * Niveau 3 du défi Decathlon : la barre de lecture de la fiche.
 * Lecture épurée (une colonne, décor et dessins décoratifs masqués), lecture à voix
 * haute (Web Speech API, sans dépendance), taille du texte et interlignage mémorisés.
 */
export default function ShopA11y() {
    const titleId = useId();
    const name = useId();
    const root = useRef<HTMLElement>(null);
    const { calm, setCalm } = useReader();
    const [preferences, setPreferences] = useState<Preferences>(DEFAULTS);
    const [speaking, setSpeaking] = useState(false);
    const [canSpeak, setCanSpeak] = useState(false);
    const [speechFailed, setSpeechFailed] = useState(false);

    // Préférences mémorisées, lues après le montage (pas de localStorage côté serveur).
    useEffect(() => {
        const stored = readPreferences();
        setPreferences(stored);
        setCalm(stored.calm);
        setCanSpeak(
            'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window,
        );
    }, [setCalm]);

    useEffect(() => {
        const html = document.documentElement;
        html.style.fontSize = ROOT_FONT_SIZES[preferences.textSize];

        const sheet = root.current?.closest('article');
        sheet?.setAttribute('data-spacing', preferences.spacing);

        return () => {
            html.style.fontSize = '';
        };
    }, [preferences.textSize, preferences.spacing]);

    // Quitter la fiche coupe la voix.
    useEffect(() => {
        return () => {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        };
    }, []);

    function update(next: Partial<Preferences>): void {
        const merged = { ...preferences, calm, ...next };
        setPreferences(merged);
        writePreferences(merged);
    }

    function toggleCalm(): void {
        setCalm(!calm);
        update({ calm: !calm });
    }

    function toggleSpeech(): void {
        const synth = window.speechSynthesis;

        if (speaking) {
            synth.cancel();
            setSpeaking(false);

            return;
        }

        const sheet = root.current?.closest('article');

        if (!sheet) {
            return;
        }

        const utterance = new SpeechSynthesisUtterance(speechScript(sheet));
        utterance.lang = 'fr-FR';
        utterance.onend = () => setSpeaking(false);
        utterance.onerror = (event) => {
            setSpeaking(false);
            setSpeechFailed(
                event.error !== 'canceled' && event.error !== 'interrupted',
            );
        };
        synth.cancel();
        synth.speak(utterance);
        setSpeechFailed(false);
        setSpeaking(true);
    }

    return (
        <section
            ref={root}
            aria-labelledby={titleId}
            className="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-sm border-[3px] border-ink bg-cream px-3 py-2 shadow-[3px_3px_0_var(--ink)]"
        >
            <h2 id={titleId} className="text-sm font-semibold">
                Confort de lecture
            </h2>

            <button
                type="button"
                aria-pressed={calm}
                onClick={toggleCalm}
                className={button}
            >
                Lecture épurée
            </button>

            <button
                type="button"
                aria-pressed={speaking}
                onClick={toggleSpeech}
                disabled={!canSpeak}
                className={button}
            >
                {speaking ? 'Arrêter la lecture' : 'Lire la fiche à voix haute'}
            </button>
            <span role="status" className="text-sm empty:hidden">
                {!canSpeak
                    ? 'Ce navigateur ne sait pas lire à voix haute.'
                    : speechFailed
                      ? "La lecture n'a pas démarré : aucune voix n'est installée sur cet appareil."
                      : ''}
            </span>

            <fieldset className="flex items-center gap-1">
                <legend className="sr-only">Taille du texte</legend>
                {TEXT_SIZES.map((option, index) => (
                    <label key={option.value} className={control}>
                        <input
                            type="radio"
                            name={`${name}-size`}
                            className="sr-only"
                            checked={preferences.textSize === option.value}
                            onChange={() => update({ textSize: option.value })}
                        />
                        <span aria-hidden="true">{option.label}</span>
                        <span className="sr-only">
                            {
                                [
                                    'Texte normal',
                                    'Texte grand',
                                    'Texte très grand',
                                ][index]
                            }
                        </span>
                    </label>
                ))}
            </fieldset>

            <button
                type="button"
                aria-pressed={preferences.spacing === 'loose'}
                onClick={() =>
                    update({
                        spacing:
                            preferences.spacing === 'loose'
                                ? 'normal'
                                : 'loose',
                    })
                }
                className={button}
            >
                Interligne aéré
            </button>
        </section>
    );
}
