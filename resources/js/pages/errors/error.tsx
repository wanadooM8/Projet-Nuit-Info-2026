import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { emit } from '@/lib/events';
import { home } from '@/routes';
import { map as museumMap, year as museumYear } from '@/routes/museum';

/**
 * Pages d'erreur du musée (MUS-11), rendues par `Inertia::handleExceptionsUsing`
 * (bootstrap/app.php) dans le décor habituel.
 *
 * Easter eggs : une année hors du musée dans l'URL (`/annee/1999`, `/annee/2050`),
 * l'horodatage fatal de 2038 (`/2147483647`), et le code Konami tapé sur la page.
 */

const FIRST_YEAR = 2006;
const LAST_YEAR = 2046;
/** 2³¹ − 1 : la dernière seconde des compteurs Unix 32 bits (19/01/2038 03:14:07 UTC). */
const UNIX_LIMIT = '2147483647';
const KONAMI = [
    'ArrowUp',
    'ArrowUp',
    'ArrowDown',
    'ArrowDown',
    'ArrowLeft',
    'ArrowRight',
    'ArrowLeft',
    'ArrowRight',
    'b',
    'a',
];

type Message = { title: string; kairo: string };

const MESSAGES: Record<number, Message> = {
    403: {
        title: 'Cette porte reste fermée.',
        kairo: "Je n'ai pas la clé. Enfin, je l'ai, mais je ne te la donne pas.",
    },
    404: {
        title: "Cette salle n'existe pas… encore.",
        kairo: "J'ai fouillé tout le couloir : rien à cette adresse. Je t'emmène ailleurs ?",
    },
    419: {
        title: 'La page a expiré.',
        kairo: 'Tu es resté trop longtemps immobile. Recharge la page et on reprend.',
    },
    429: {
        title: 'Doucement !',
        kairo: "Trop de demandes d'un coup. Laisse une minute au musée pour souffler.",
    },
    500: {
        title: 'Une vitrine est tombée.',
        kairo: "Une erreur côté serveur. Ce n'est pas moi. Probablement.",
    },
    503: {
        title: 'Musée fermé pour travaux.',
        kairo: 'On installe de nouvelles salles. Reviens dans quelques minutes.',
    },
};

/** Message spécial selon l'URL demandée (easter eggs), sinon `null`. */
function easterEgg(path: string): (Message & { year?: number }) | null {
    if (path.includes(UNIX_LIMIT)) {
        return {
            title: '19 janvier 2038, 03:14:07.',
            kairo: `${UNIX_LIMIT} secondes après le 1ᵉʳ janvier 1970, les vieux compteurs 32 bits débordent. Je garde la solution au chaud, en 2038.`,
            year: 2038,
        };
    }

    const asked = /^\/annee\/(-?\d+)/.exec(path);

    if (!asked) {
        return null;
    }

    const year = Number(asked[1]);

    if (year === 1999 || year === 2000) {
        return {
            title: `${year} : le bug de l'an 2000.`,
            kairo: "Tout le monde avait peur que les ordinateurs confondent 2000 et 1900. Moi, je n'existais pas. Le musée ouvre en 2006.",
            year: FIRST_YEAR,
        };
    }

    if (year < FIRST_YEAR) {
        return {
            title: `${year} ? Trop tôt.`,
            kairo: `Avant ${FIRST_YEAR}, cette aile du musée n'est pas construite. Commençons par la première salle.`,
            year: FIRST_YEAR,
        };
    }

    if (year > LAST_YEAR) {
        return {
            title: `${year} ? Porte verrouillée.`,
            kairo: `Après ${LAST_YEAR}, j'ai fermé à clé. Pour ton bien, évidemment.`,
            year: LAST_YEAR,
        };
    }

    return null;
}

function randomYear(): number {
    return (
        FIRST_YEAR + Math.floor(Math.random() * (LAST_YEAR - FIRST_YEAR + 1))
    );
}

export default function ErrorPage({ status }: { status: number }) {
    const { url } = usePage();
    const path = url.split('?')[0];
    const special = status === 404 ? easterEgg(path) : null;
    const message = special ?? MESSAGES[status] ?? MESSAGES[500];
    const [konami, setKonami] = useState(false);
    const progress = useRef(0);

    useEffect(() => {
        emit('app:error', {
            kind: status === 404 ? 'not-found' : 'server',
        });
    }, [status]);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            const expected = KONAMI[progress.current];
            const key =
                event.key.length === 1 ? event.key.toLowerCase() : event.key;

            progress.current =
                key === expected
                    ? progress.current + 1
                    : key === KONAMI[0]
                      ? 1
                      : 0;

            if (progress.current === KONAMI.length) {
                progress.current = 0;
                setKonami(true);
                emit('mascot:say', {
                    text: '↑↑↓↓←→←→BA ? Tricheur. Bon, d’accord : je t’ouvre une salle au hasard.',
                    mood: 'sly',
                    priority: 'high',
                });
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const visitRandom = () => {
        router.visit(museumYear(randomYear()).url);
    };

    return (
        <>
            <Head title={`Erreur ${status}`} />
            <section className="relative z-10 grid min-h-dvh place-items-center p-6">
                <div className="grid w-full max-w-xl gap-4 rounded-lg border-[3px] border-ink bg-cream p-6 text-ink shadow-[6px_6px_0_var(--ink)]">
                    <p className="text-sm font-semibold text-era-strong">
                        Erreur {status}
                    </p>
                    <h1 className="text-2xl leading-tight font-semibold">
                        {message.title}
                    </h1>
                    <p>
                        <span className="font-semibold">Kairo : </span>
                        {message.kairo}
                    </p>
                    {konami ? (
                        <p role="status" className="font-semibold">
                            Code accepté. Le bouton « Une année au hasard » est
                            à toi.
                        </p>
                    ) : null}
                    <div className="flex flex-wrap gap-3">
                        {special?.year ? (
                            <Link
                                href={museumYear(special.year).url}
                                className="rounded-md border-[3px] border-ink bg-era px-4 py-2 font-semibold text-era-on"
                            >
                                Aller en {special.year}
                            </Link>
                        ) : null}
                        <button
                            type="button"
                            onClick={visitRandom}
                            className="rounded-md border-[3px] border-ink bg-[#e9c46a] px-4 py-2 font-semibold"
                        >
                            Une année au hasard
                        </button>
                        <Link
                            href={home.url()}
                            className="rounded-md border-[3px] border-ink px-4 py-2 font-semibold"
                        >
                            Retour en 2026
                        </Link>
                        <Link
                            href={museumMap.url()}
                            className="self-center underline"
                        >
                            Plan du musée
                        </Link>
                    </div>
                </div>
            </section>
        </>
    );
}
