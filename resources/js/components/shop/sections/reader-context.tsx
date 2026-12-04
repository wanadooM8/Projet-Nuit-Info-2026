import { createContext, useContext, useMemo, useState } from 'react';
import type { ReactNode } from 'react';

export type ReaderLevel = 'beginner' | 'expert';

type ReaderContextValue = {
    /** Niveau de lecture de la fiche (débutant par défaut). */
    level: ReaderLevel;
    setLevel: (level: ReaderLevel) => void;
    /** Lecture épurée : les sections secondaires se replient (SHP-03). */
    calm: boolean;
    setCalm: (calm: boolean) => void;
};

const ReaderContext = createContext<ReaderContextValue>({
    level: 'beginner',
    setLevel: () => {},
    calm: false,
    setCalm: () => {},
});

export function ReaderProvider({ children }: { children: ReactNode }) {
    const [level, setLevel] = useState<ReaderLevel>('beginner');
    const [calm, setCalm] = useState(false);
    const value = useMemo(
        () => ({ level, setLevel, calm, setCalm }),
        [level, calm],
    );

    return (
        <ReaderContext.Provider value={value}>
            {children}
        </ReaderContext.Provider>
    );
}

/** Lu par les sections, l'outil d'accessibilité (SHP-03) et l'explication (SHP-04). */
export function useReader(): ReaderContextValue {
    return useContext(ReaderContext);
}
