import { useEffect, useState } from 'react';
import type { ReaderLevel } from '@/components/shop/sections/reader-context';
import type { ShopProduct, ShopReview } from '@/components/shop/sections/types';
import { explain as explainRoute } from '@/routes/shop';

export type Explanation = {
    level: ReaderLevel;
    text: string;
    reviews: ShopReview[];
};

/** Une réponse par produit et par niveau : rebasculer ne relance pas de requête. */
const cache = new Map<string, Promise<Explanation>>();

function xsrfToken(): string {
    const match = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie);

    return match ? decodeURIComponent(match[1]) : '';
}

function request(slug: string, level: ReaderLevel): Promise<Explanation> {
    const key = `${slug}:${level}`;
    const cached = cache.get(key);

    if (cached) {
        return cached;
    }

    const pending = fetch(explainRoute(slug).url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        credentials: 'same-origin',
        body: JSON.stringify({ level }),
    }).then(async (response) => {
        if (!response.ok) {
            throw new Error(String(response.status));
        }

        return (await response.json()) as Explanation;
    });

    pending.catch(() => {
        cache.delete(key);
    });
    cache.set(key, pending);

    return pending;
}

/**
 * Fiche lue au niveau choisi (moteur de règles côté serveur, SPEC.md § 9.8).
 * Repli immédiat et hors ligne : le texte pré-écrit du niveau et les avis dans leur ordre d'origine.
 */
export function useExplain(
    product: ShopProduct,
    level: ReaderLevel,
): Explanation {
    const fallback: Explanation = {
        level,
        text: product.texts[level],
        reviews: product.reviews,
    };
    const [result, setResult] = useState<Explanation | null>(null);

    useEffect(() => {
        let active = true;

        request(product.slug, level)
            .then((explanation) => {
                if (active) {
                    setResult(explanation);
                }
            })
            .catch(() => {
                // Le repli (texte pré-écrit) reste affiché.
            });

        return () => {
            active = false;
        };
    }, [product.slug, level]);

    return result?.level === level ? result : fallback;
}
