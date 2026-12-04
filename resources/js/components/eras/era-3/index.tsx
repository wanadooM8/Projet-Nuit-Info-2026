import './era-3.css';

/**
 * Décor de l'époque 3 (2026–2035 · La ville qui cultive) : serre urbaine ouverte sur
 * les toits végétalisés, verrière en bois, étagère potagère et panneau solaire.
 */
export default function Era3Decor() {
    return (
        <div className="era3-room">
            <div className="era3-outside" />
            <div className="era3-wall">
                <div className="era3-baseboard" />
            </div>
            <div className="era3-side era3-side-l" />
            <div className="era3-side era3-side-r" />
            <div className="era3-ceiling" />
            <div className="era3-floor" />
            <div className="era3-furniture" />
        </div>
    );
}
