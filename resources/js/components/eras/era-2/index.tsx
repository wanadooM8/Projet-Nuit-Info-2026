import './era-2.css';

/**
 * Décor de l'époque 2 (2016–2025 · Tout en réseau) : studio néon, murs violet nuit,
 * panneaux acoustiques, néons cyan et rose, cœur « like » au mur, ring light avec
 * smartphone et casque VR sur un caisson, sol en dalles sombres.
 */
export default function Era2Decor() {
    return (
        <div className="era2-room">
            <div className="era2-wall" />
            <div className="era2-side era2-side-l" />
            <div className="era2-side era2-side-r" />
            <div className="era2-ceiling" />
            <div className="era2-floor" />
            <div className="era2-furniture" />
        </div>
    );
}
