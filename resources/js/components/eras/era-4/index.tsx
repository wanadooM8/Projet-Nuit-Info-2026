import './era-4.css';

/**
 * Décor de l'époque 4 (2036–2046 · La Terre réparée) : salle blanche reprise par la
 * nature, plafond éventré sur le ciel, mur gauche ouvert (briques) sur les collines,
 * les éoliennes et les panneaux solaires, fenêtre dorée, lierre et grande plante en pot.
 * Le lierre « glitche » de plus en plus avec la malice de Kairo (`--glitch`).
 */
export default function Era4Decor() {
    return (
        <div className="era4-room">
            <div className="era4-outside" />
            <div className="era4-wall">
                <div className="era4-ivy era-glitch" />
            </div>
            <div className="era4-side era4-side-l" />
            <div className="era4-side era4-side-r" />
            <div className="era4-ceiling" />
            <div className="era4-floor" />
            <div className="era4-furniture" />
        </div>
    );
}
