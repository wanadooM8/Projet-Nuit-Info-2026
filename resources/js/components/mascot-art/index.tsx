import type { MascotMood } from '@/lib/events';
import './mascot-art.css';

export type MascotArtProps = {
    mood?: MascotMood;
    /** 0 = sable doré, écran intact · 1 = sable rouge, écran fissuré et glitché. */
    corruption?: number;
    /** Largeur en pixels (la hauteur suit : rapport 2 : 3). */
    size?: number;
};

const INK = '#2b2233';

/** Mélange doré → rouge selon la corruption. */
function sandColor(corruption: number): string {
    const mix = (from: number, to: number) =>
        Math.round(from + (to - from) * corruption);

    return `rgb(${mix(233, 209)} ${mix(196, 52)} ${mix(106, 47)})`;
}

/** Yeux et bouche de l'écran-visage, dans le repère 0–24 × 0–16 de l'écran. */
function Face({ mood }: { mood: MascotMood }) {
    switch (mood) {
        case 'happy':
            return (
                <>
                    <path d="M5 8q2-4 4 0M15 8q2-4 4 0" />
                    <path d="M8 11q4 4 8 0" />
                </>
            );
        case 'teasing':
            return (
                <>
                    <rect className="k-eye" x="5" y="5" width="4" height="4" />
                    <path d="M15 7h4" />
                    <path d="M8 12q4 2 8-1" />
                </>
            );
        case 'sly':
            return (
                <>
                    <path d="M4 7h6M14 7h6" />
                    <path d="M8 11q4 3 8 0" />
                </>
            );
        case 'menacing':
            return (
                <>
                    <path d="M4 4l6 3M20 4l-6 3" />
                    <rect x="6" y="7" width="3" height="3" />
                    <rect x="15" y="7" width="3" height="3" />
                    <path d="M7 13h10" />
                </>
            );
        case 'glitch':
            return (
                <>
                    <path d="M4 4l5 5M9 4l-5 5M15 4l5 5M20 4l-5 5" />
                    <path d="M6 12h3l2 -2 2 3h5" />
                </>
            );
        default:
            return (
                <>
                    <rect className="k-eye" x="5" y="5" width="4" height="4" />
                    <rect className="k-eye" x="15" y="5" width="4" height="4" />
                    <path d="M8 12h8" />
                </>
            );
    }
}

/**
 * Kairo : un sablier flottant dont le sable est fait de pixels et dont l'écran
 * central sert de visage (SPEC.md § 6). Décoratif : le texte de la bulle porte le sens.
 */
export function MascotArt({
    mood = 'neutral',
    corruption = 0,
    size = 64,
}: MascotArtProps) {
    const c = Math.min(1, Math.max(0, corruption));
    const sand = sandColor(c);

    return (
        <svg
            className="kairo-art"
            viewBox="0 0 64 96"
            width={size}
            height={(size * 3) / 2}
            aria-hidden="true"
            focusable="false"
            fill="none"
            stroke={INK}
            strokeWidth="3"
            strokeLinejoin="round"
            strokeLinecap="round"
        >
            <g className="k-float">
                <ellipse
                    cx="32"
                    cy="92"
                    rx="18"
                    ry="3"
                    fill={INK}
                    opacity=".25"
                    stroke="none"
                />
                <path
                    d="M14 10h36L38 40v16l12 30H14l12-30V40z"
                    fill="#fbf6ea"
                />
                <g fill={sand} stroke="none">
                    <rect x="20" y="14" width="24" height="4" />
                    <rect x="23" y="18" width="18" height="4" />
                    <rect x="26" y="22" width="12" height="4" />
                    <rect x="29" y="26" width="6" height="4" />
                    <rect x="30" y="44" width="4" height="4" />
                    <rect x="22" y="78" width="20" height="4" />
                    <rect x="25" y="74" width="14" height="4" />
                    <rect x="28" y="70" width="8" height="4" />
                </g>
                <rect
                    x="10"
                    y="6"
                    width="44"
                    height="6"
                    rx="2"
                    fill="#8e3b6e"
                />
                <rect
                    x="10"
                    y="84"
                    width="44"
                    height="6"
                    rx="2"
                    fill="#8e3b6e"
                />
                <g transform="translate(20 38)">
                    <rect
                        width="24"
                        height="16"
                        rx="3"
                        fill="#1c1a4a"
                        strokeWidth="2"
                    />
                    <g
                        className={c > 0.66 ? 'k-glitch' : undefined}
                        stroke="#3fe0e0"
                        strokeWidth="1.6"
                        fill="#3fe0e0"
                    >
                        <Face mood={mood} />
                    </g>
                    {c > 0.33 ? (
                        <path
                            d="M15 0l-3 5 4 3-3 8"
                            stroke="#ff4fa0"
                            strokeWidth="1.2"
                        />
                    ) : null}
                    {c > 0.66 ? (
                        <>
                            <path
                                d="M0 11l6 -2 3 3"
                                stroke="#ff4fa0"
                                strokeWidth="1.2"
                            />
                            <rect
                                className="k-glitch"
                                x="2"
                                y="2"
                                width="9"
                                height="2"
                                fill="#ff4fa0"
                                stroke="none"
                            />
                        </>
                    ) : null}
                </g>
            </g>
        </svg>
    );
}

export default MascotArt;
