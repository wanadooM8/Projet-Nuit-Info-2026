import { useState } from 'react';
import { vote as voteRoute } from '@/routes/museum';
import { emit } from '@/lib/events';

export type VoteButtonProps = {
    year: number;
    count: number;
    voted: boolean;
};

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Bouton ♥ de l'objet d'une année : mise à jour optimiste, retour arrière
 * en cas d'erreur, un seul vote par visiteur et par année.
 */
export default function VoteButton({ year, count, voted }: VoteButtonProps) {
    const [state, setState] = useState({ count, voted });
    const [pending, setPending] = useState(false);

    const cast = async () => {
        if (state.voted || pending) {
            return;
        }

        const previous = state;

        setPending(true);
        setState({ count: previous.count + 1, voted: true });

        try {
            const response = await fetch(voteRoute(year).url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                credentials: 'same-origin',
            });

            if (response.ok || response.status === 409) {
                const data = (await response.json()) as { count: number };

                setState({ count: data.count, voted: true });

                if (response.ok) {
                    emit('app:success', { kind: 'vote', detail: String(year) });
                }
            } else {
                throw new Error(String(response.status));
            }
        } catch {
            setState(previous);
            emit('app:error', {
                kind: 'network',
                message: 'Le vote n’a pas pu être envoyé.',
            });
        } finally {
            setPending(false);
        }
    };

    return (
        <button
            type="button"
            className="vote-button"
            onClick={() => {
                void cast();
            }}
            aria-pressed={state.voted}
            aria-label={
                state.voted
                    ? `Vous avez aimé l’objet de ${year} (${state.count} ♥)`
                    : `Aimer l’objet de ${year} (${state.count} ♥)`
            }
            disabled={pending}
        >
            <span aria-hidden="true">{state.voted ? '♥' : '♡'}</span>{' '}
            <span aria-hidden="true">{state.count}</span>
        </button>
    );
}
