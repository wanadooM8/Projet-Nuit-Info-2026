import './era-1.css';

/**
 * Décor de l'époque 1 (2006–2015 · L'écran partout) : salon pop avec papier peint
 * à cercles concentriques, murs orange, télé cathodique « AV 1 », lampadaire et tapis rond.
 */
export default function Era1Decor() {
    return (
        <div className="era1-room">
            <div className="era1-wall">
                <div className="era1-switch" />
                <div className="era1-baseboard" />
            </div>
            <div className="era1-side era1-side-l" />
            <div className="era1-side era1-side-r" />
            <div className="era1-ceiling" />
            <div className="era1-floor" />
            <div className="era1-furniture" />
        </div>
    );
}
