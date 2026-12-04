import { Head } from '@inertiajs/react';
import { home } from '@/routes';

const shortcuts: Array<{ keys: string; action: string }> = [
    { keys: '← / →', action: 'Reculer ou avancer d’une année' },
    { keys: 'Molette', action: 'Reculer ou avancer d’une année' },
    { keys: 'Glisser', action: 'Marcher dans le couloir (souris ou doigt)' },
    { keys: 'M', action: 'Ouvrir le menu des années' },
    { keys: 'Échap', action: 'Fermer le menu, la bulle ou la finale' },
];

/** Aide : gestes, raccourcis (SPEC.md § 9.7) et accessibilité. */
export default function Help() {
    return (
        <>
            <Head title="Aide" />
            <section className="mx-auto max-w-2xl space-y-6 p-6">
                <h1 className="text-3xl font-bold">Aide</h1>

                <div>
                    <h2 className="text-xl font-semibold">
                        Se déplacer dans le musée
                    </h2>
                    <table className="mt-2 w-full text-left">
                        <thead>
                            <tr>
                                <th scope="col" className="py-1 pr-4">
                                    Touche ou geste
                                </th>
                                <th scope="col" className="py-1">
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {shortcuts.map((shortcut) => (
                                <tr key={shortcut.keys}>
                                    <td className="py-1 pr-4 font-mono">
                                        {shortcut.keys}
                                    </td>
                                    <td className="py-1">{shortcut.action}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    <p className="mt-2 text-sm">
                        Les raccourcis à une lettre ne fonctionnent pas pendant
                        la saisie de texte.
                    </p>
                </div>

                <div>
                    <h2 className="text-xl font-semibold">Accessibilité</h2>
                    <p>
                        Le musée respecte le réglage « réduire les animations »
                        de votre appareil. Toutes les salles sont aussi listées
                        sur le plan du musée.
                    </p>
                    {/* Rechargement complet : l'intro (MUS-12) ne se joue qu'à l'arrivée. */}
                    <p className="mt-2">
                        <a
                            href={home.url({ query: { intro: '1' } })}
                            className="underline"
                        >
                            Revoir l'intro
                        </a>
                    </p>
                </div>
            </section>
        </>
    );
}
